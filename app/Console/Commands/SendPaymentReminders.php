<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\EnrollmentFees;
use App\Models\Payments;
use App\Models\User;
use App\Mail\PaymentReminder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SendPaymentReminders extends Command
{
    protected $signature = 'payments:send-reminders';
    protected $description = 'Send payment reminder emails to parents for upcoming due payments';

    public function handle()
    {
        $this->info('Checking for upcoming payment dues...');

        // Get the reminder date (e.g., 3 days before due date)
        $reminderDate = Carbon::now()->addDays(3)->format('Y-m-d');
        $today = Carbon::now()->format('Y-m-d');

        // Find enrollment fees with upcoming due dates
        $upcomingDues = EnrollmentFees::where('is_deleted', 0)
            ->whereDate('due_at', '<=', $reminderDate)
            ->whereDate('due_at', '>=', $today)
            ->with(['enrollment.student.studentInfo', 'fee'])
            ->get();

        $emailsSent = 0;

        foreach ($upcomingDues as $enrollmentFee) {
            try {
                // Calculate total payments made
                $totalPaid = Payments::where('enrollment_fee_id', $enrollmentFee->id)
                    ->where('is_deleted', 0)
                    ->where('status', 'Approved') // Only count approved payments
                    ->sum('amount');

                // Calculate remaining balance
                if ($enrollmentFee->is_installment) {
                    $totalDue = $enrollmentFee->downpayment + ($enrollmentFee->monthly * $enrollmentFee->months);
                } else {
                    $totalDue = $enrollmentFee->amount;
                }

                $remainingBalance = $totalDue - $totalPaid;

                // Skip if already fully paid
                if ($remainingBalance <= 0) {
                    continue;
                }

                // Get parent information
                $student = $enrollmentFee->enrollment->student;
                $parentId = $student->studentInfo->parent_user_id ?? null;

                if (!$parentId) {
                    $this->warn("No parent found for student: {$student->first_name} {$student->last_name}");
                    continue;
                }

                $parent = User::find($parentId);

                if (!$parent || !$parent->email) {
                    $this->warn("No email found for parent of student: {$student->first_name} {$student->last_name}");
                    continue;
                }

                // Calculate amount due for this period
                if ($enrollmentFee->is_installment) {
                    $amountDue = $enrollmentFee->monthly;
                } else {
                    $amountDue = $remainingBalance;
                }

                // Prepare email data
                $emailData = [
                    'parent_name' => $parent->first_name . ' ' . $parent->last_name,
                    'student_name' => $student->first_name . ' ' . $student->last_name,
                    'fee_name' => $enrollmentFee->fee->name,
                    'due_amount' => $amountDue,
                    'total_remaining' => $remainingBalance,
                    'due_date' => Carbon::parse($enrollmentFee->due_at)->format('F d, Y'),
                    'is_installment' => $enrollmentFee->is_installment,
                    'monthly_amount' => $enrollmentFee->monthly ?? null,
                ];

                // Send email
                Mail::to($parent->email)->send(new PaymentReminder($emailData));

                $emailsSent++;
                $this->info("Reminder sent to: {$parent->email} for student: {$student->first_name} {$student->last_name}");

            } catch (\Exception $e) {
                $this->error("Failed to send reminder: " . $e->getMessage());
                \Log::error('Payment reminder failed: ' . $e->getMessage());
            }
        }

        $this->info("Payment reminders sent: {$emailsSent}");
        return 0;
    }
}