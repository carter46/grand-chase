<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Settings;
use App\Models\Wdmethod;
use App\Models\Withdrawal;
use App\Mail\NewNotification;
use App\Traits\PingServer;
use App\Helpers\NotificationHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ManageWithdrawalController extends Controller
{
    use PingServer;

    /** Statuses where the transfer amount is currently out of the user's balance. */
    private const DEBITED_STATUSES = ['Pending', 'On-hold', 'Processed', 'Successful'];

    /** Set when a customer email fails so the admin sees it instead of a 500 after the change saved. */
    private $mailFailed = false;

    private function sendMailSafely(string $to, NewNotification $mail): void
    {
        try {
            Mail::to($to)->send($mail);
        } catch (\Throwable $e) {
            report($e);
            $this->mailFailed = true;
        }
    }

    private function deductAmount(Withdrawal $withdrawal): float
    {
        $amount = $withdrawal->to_deduct !== null && $withdrawal->to_deduct !== ''
            ? $withdrawal->to_deduct
            : $withdrawal->amount;

        return (float) $amount;
    }

    //process withdrawals
    public function pwithdrawal(Request $request)
    {
        $withdrawal=Withdrawal::where('id',$request->id)->first();
        $user=User::where('id',$withdrawal->user)->first();
        if ($deny = \App\Support\DemoUserVisibility::denyPeerAccessRedirect($user)) {
            return $deny;
        }
       
        $created_at = (isset($request->date) && trim((string) $request->date) !== '')
            ? $request->date
            : $withdrawal->created_at;

        // Already-terminal simulation outcomes should not be re-processed blindly.
        $currentStatus = (string) ($withdrawal->status ?? '');
        if (in_array($currentStatus, ['Failed', 'Rejected'], true) && $request->action !== 'Paid') {
            return redirect()->route('mwithdrawals')
                ->with('message', 'This transfer is already ' . $currentStatus . ' and cannot be rejected or held again.');
        }

        if ($request->action == "Paid") {
            // Rejected (refunded) and Failed (never debited) transfers have no money out;
            // marking them Paid must take the amount again or the user keeps it.
            $needsDebit = !in_array($currentStatus, self::DEBITED_STATUSES, true);
            $amount = $this->deductAmount($withdrawal);

            $result = DB::transaction(function () use ($withdrawal, $user, $needsDebit, $amount, $created_at) {
                $locked = Withdrawal::where('id', $withdrawal->id)->lockForUpdate()->first();
                $lockedStatus = (string) ($locked->status ?? '');
                $debitNow = $needsDebit && !in_array($lockedStatus, self::DEBITED_STATUSES, true);

                if ($debitNow) {
                    $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                    if ((float) $lockedUser->account_bal < $amount) {
                        return 'insufficient';
                    }
                    User::where('id', $lockedUser->id)->update([
                        'account_bal' => $lockedUser->account_bal - $amount,
                    ]);
                }

                Withdrawal::where('id', $locked->id)->update([
                    'status' => 'Processed',
                    'created_at' => $created_at,
                ]);

                return 'ok';
            });

            if ($result === 'insufficient') {
                return redirect()->route('mwithdrawals')->with(
                    'message',
                    'Cannot mark as Paid: this transfer was ' . $currentStatus . ' so the amount is not currently deducted, '
                    . 'and the user\'s balance is too low to deduct it again.'
                );
            }

            // Create notification for successful withdrawal
            NotificationHelper::create(
                $user,
                'Your withdrawal request of ' . $withdrawal->amount . ' via ' . $withdrawal->payment_mode . ' has been processed and approved.',
                'Withdrawal Approved',
                'success',
                'check-circle',
                route('withdrawalsdeposits')
            );

            $settings=Settings::where('id', '=', '1')->first();
            $message = "This is to inform you that your transfer request of $settings->currency$withdrawal->amount  to  $withdrawal->accountname  have approved.";

            $this->sendMailSafely($user->email, new NewNotification($message, 'Successful Transfer', $user->name));
        }elseif($request->action == "On-hold"){
            Withdrawal::where('id',$request->id)
            ->update([
                'status' => 'On-hold',
                'created_at'=> $created_at,
            ]);

            // Create notification for on-hold withdrawal
            NotificationHelper::create(
                $user,
                'Your withdrawal request of ' . $withdrawal->amount . ' via ' . $withdrawal->payment_mode . ' has been placed on hold. Please contact support for more information.',
                'Withdrawal On Hold',
                'warning',
                'alert-triangle',
                route('withdrawalsdeposits')
            );

            $settings=Settings::where('id', '=', '1')->first();
            $message = "This is to inform you that your transfer request of $settings->currency$withdrawal->amount to $withdrawal->accountname is currently On-hold; contact support on $settings->contact_email for more details ";
     
            $this->sendMailSafely($user->email, new NewNotification($message, 'On-hold transfer Transaction', $user->name));
        }
        else {

            if($withdrawal->user==$user->id){
                // Only refund if the amount is currently out of the balance.
                // Failed transfers never debit; refunding them would inflate balances.
                $amount = $this->deductAmount($withdrawal);

                $wasDebited = DB::transaction(function () use ($withdrawal, $user, $amount, $created_at) {
                    $locked = Withdrawal::where('id', $withdrawal->id)->lockForUpdate()->first();
                    $debited = in_array((string) ($locked->status ?? ''), self::DEBITED_STATUSES, true);

                    if ($debited) {
                        $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                        User::where('id', $lockedUser->id)->update([
                            'account_bal' => $lockedUser->account_bal + $amount,
                        ]);
                    }

                    Withdrawal::where('id', $locked->id)->update([
                        'status' => 'Rejected',
                        'created_at' => $created_at,
                    ]);

                    return $debited;
                });

                // Create notification for rejected withdrawal
                NotificationHelper::create(
                    $user,
                    $wasDebited
                        ? 'Your withdrawal request of ' . $withdrawal->amount . ' via ' . $withdrawal->payment_mode . ' has been rejected. The funds have been returned to your account.'
                        : 'Your withdrawal request of ' . $withdrawal->amount . ' via ' . $withdrawal->payment_mode . ' has been rejected.',
                    'Withdrawal Rejected',
                    'danger',
                    'x-circle',
                    route('withdrawalsdeposits')
                );

                if ($request->emailsend == "true") {
                    $this->sendMailSafely($user->email, new NewNotification(
                        (string) ($request->reason ?? ''),
                        trim((string) ($request->subject ?? '')) !== '' ? $request->subject : 'Transfer Rejected',
                        $user->name
                    ));
                }
                
              }
            
        }

        if ($this->mailFailed) {
            return redirect()->route('mwithdrawals')->with(
                'success',
                'Action successful. The customer email could not be sent (mail server error), but the change was saved.'
            );
        }

        return redirect()->route('mwithdrawals')->with('success', 'Action successful!');
    }

    
    public function processwithdraw($id){
         $with = Withdrawal::where('id',$id)->first();
         $method = Wdmethod::where('name', $with->payment_mode)->first();
         $user = User::where('id', $with->user)->first();
         if ($deny = \App\Support\DemoUserVisibility::denyPeerAccessRedirect($user)) {
             return $deny;
         }
        return view('admin.Withdrawals.pwithrdawal',[
            'withdrawal' => $with,
            'method' => $method,
            'user' => $user,
            'title'=>'Process withdrawal Request',
        ]);
    }
}