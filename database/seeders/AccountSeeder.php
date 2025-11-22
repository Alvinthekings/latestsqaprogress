<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Account;
use App\Models\Transaction;

class AccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user first
        $admin = User::create([
            'name' => 'System Administrator',
            'first_name' => 'System',
            'last_name' => 'Administrator',
            'email' => 'admin@piggybank.com',
            'username' => 'admin',
            'password' => bcrypt('admin123'),
            'phone' => '+639171234567',
            'date_of_birth' => '1990-01-01',
            'gender' => 'other',
            'address' => 'PIGGY Bank Head Office',
            'city' => 'Manila',
            'zip_code' => '1000',
            'occupation' => 'System Administrator',
            'monthly_income' => 100000,
            'initial_deposit' => 0,
            'is_admin' => true,
            'admin_since' => now(),
            'admin_role' => 'super_admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        // Create admin's account (optional - admin might not need a bank account)
        Account::create([
            'user_id' => $admin->id,
            'account_number' => Account::generateAccountNumber(),
            'account_type' => 'savings',
            'balance' => 0,
            'available_balance' => 0,
            'status' => 'active',
            'branch_code' => '001001'
        ]);

        // Create dummy users
        $users = [
            [
                'name' => 'John Doe',
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john.doe@example.com',
                'username' => 'john.doe',
                'password' => bcrypt('password123'),
                'phone' => '+639171234568',
                'date_of_birth' => '1985-06-15',
                'gender' => 'male',
                'address' => '123 Sample Street, Makati City',
                'city' => 'Makati City',
                'zip_code' => '1200',
                'occupation' => 'Software Engineer',
                'monthly_income' => 50000,
                'initial_deposit' => 10000,
                'status' => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name' => 'Jane Smith',
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'email' => 'jane.smith@example.com',
                'username' => 'jane.smith',
                'password' => bcrypt('password123'),
                'phone' => '+639171234569',
                'date_of_birth' => '1988-03-22',
                'gender' => 'female',
                'address' => '456 Demo Avenue, Quezon City',
                'city' => 'Quezon City',
                'zip_code' => '1100',
                'occupation' => 'Marketing Manager',
                'monthly_income' => 60000,
                'initial_deposit' => 15000,
                'status' => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name' => 'Mike Johnson',
                'first_name' => 'Mike',
                'last_name' => 'Johnson',
                'email' => 'mike.johnson@example.com',
                'username' => 'mike.johnson',
                'password' => bcrypt('password123'),
                'phone' => '+639171234570',
                'date_of_birth' => '1992-11-08',
                'gender' => 'male',
                'address' => '789 Test Boulevard, Taguig City',
                'city' => 'Taguig City',
                'zip_code' => '1630',
                'occupation' => 'Business Analyst',
                'monthly_income' => 45000,
                'initial_deposit' => 8000,
                'status' => 'active',
                'email_verified_at' => now(),
            ]
        ];

        foreach ($users as $userData) {
            $user = User::create($userData);

            // Create primary savings account
            $savingsAccount = Account::create([
                'user_id' => $user->id,
                'account_number' => Account::generateAccountNumber(),
                'account_type' => 'savings',
                'balance' => $userData['initial_deposit'],
                'available_balance' => $userData['initial_deposit'],
                'status' => 'active',
                'branch_code' => '001001'
            ]);

            // Create initial deposit transaction
            Transaction::create([
                'account_id' => $savingsAccount->id,
                'transaction_id' => Transaction::generateTransactionId(),
                'type' => 'initial_deposit',
                'amount' => $userData['initial_deposit'],
                'balance_before' => 0,
                'balance_after' => $userData['initial_deposit'],
                'description' => 'Initial Deposit - Account Opening',
                'reference_number' => 'INIT' . rand(100000, 999999),
                'status' => 'completed',
                'created_at' => $user->created_at,
            ]);

            // Create checking account
            $checkingAccount = Account::create([
                'user_id' => $user->id,
                'account_number' => Account::generateAccountNumber(),
                'account_type' => 'checking',
                'balance' => rand(500, 15000),
                'available_balance' => rand(400, 12000),
                'status' => 'active',
                'branch_code' => '001001'
            ]);

            // Create dummy transactions for both accounts
            $this->createDummyTransactions($savingsAccount);
            $this->createDummyTransactions($checkingAccount);
        }
    }

    private function createDummyTransactions(Account $account)
    {
        $transactionTypes = ['deposit', 'withdrawal', 'transfer', 'payment'];
        $descriptions = [
            'deposit' => ['Salary Deposit', 'Cash Deposit', 'Transfer In', 'Refund'],
            'withdrawal' => ['ATM Withdrawal', 'Cash Withdrawal', 'Transfer Out'],
            'transfer' => ['Online Transfer', 'Wire Transfer', 'Internal Transfer'],
            'payment' => ['Bill Payment', 'Online Payment', 'Merchant Payment']
        ];

        $currentBalance = $account->balance;

        for ($i = 0; $i < 20; $i++) {
            $type = $transactionTypes[array_rand($transactionTypes)];
            $amount = rand(50, 2000);
            
            if ($type === 'withdrawal' || $type === 'payment') {
                $amount = -$amount;
            }

            $balanceBefore = $currentBalance;
            $currentBalance += $amount;
            
            Transaction::create([
                'account_id' => $account->id,
                'transaction_id' => Transaction::generateTransactionId(),
                'type' => $type,
                'amount' => abs($amount),
                'balance_before' => $balanceBefore,
                'balance_after' => $currentBalance,
                'description' => $descriptions[$type][array_rand($descriptions[$type])],
                'reference_number' => 'REF' . rand(100000, 999999),
                'status' => 'completed',
                'created_at' => now()->subDays(rand(1, 30))
            ]);
        }

        // Update account balance to final calculated balance
        $account->update(['balance' => $currentBalance]);
    }
}
