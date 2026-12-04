<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class InstallBlogCommand extends Command
{
    protected $signature = 'blog:install
        {--name= : Administrator name}
        {--email= : Administrator email}
        {--password= : Administrator password (min 8 characters)}';

    protected $description = 'Prepare the database, default category, and first administrator.';

    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);

        $default = Category::query()->where('is_default', true)->first();

        if (! $default) {
            $default = Category::firstOrCreate(
                ['slug' => 'uncategorized'],
                ['name' => '未分类', 'show_in_nav' => false, 'position' => 0],
            );

            $default->forceFill(['is_default' => true])->save();
        }

        $name = $this->option('name') ?: $this->ask('Administrator name', 'Site Admin');
        $email = $this->option('email') ?: $this->ask('Administrator email', 'admin@example.com');
        $password = $this->option('password');

        if (! $password) {
            $password = $this->secret('Administrator password (min 8 characters)');
        }

        if (! is_string($password) || strlen($password) < 8) {
            $this->error('Password must be at least 8 characters.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user) {
            $this->warn("User {$email} already exists; leaving it unchanged.");

            return self::SUCCESS;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->info("Administrator {$email} created.");
        $this->line('Default category: '.$default->name);
        $this->line('Run `php artisan serve --host=0.0.0.0 --port=8080` to start the blog.');

        return self::SUCCESS;
    }
}
