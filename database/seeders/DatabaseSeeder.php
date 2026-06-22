<?php

namespace Database\Seeders;

use App\Models\Chat;
use App\Models\ChatMember;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds a small but realistic dataset: a platform admin, a handful of
     * regular users, one private chat, and one group chat with messages —
     * enough to click around the UI immediately after migrating.
     */
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Platform Admin',
            'username' => 'platformadmin',
            'profile_name' => 'Admin',
            'email' => 'admin@chitchat.test',
            'password' => Hash::make('password'),
            'age' => 30,
            'gender' => 'prefer_not_to_say',
            'phone_number' => '0000000000',
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);

        $alice = User::create([
            'name' => 'Alice Johnson',
            'username' => 'alice',
            'profile_name' => 'Alice',
            'email' => 'alice@chitchat.test',
            'password' => Hash::make('password'),
            'age' => 27,
            'gender' => 'female',
            'phone_number' => '1111111111',
            'bio' => 'Coffee, code, repeat.',
            'email_verified_at' => now(),
        ]);

        $bob = User::create([
            'name' => 'Bob Martinez',
            'username' => 'bob',
            'profile_name' => 'Bob',
            'email' => 'bob@chitchat.test',
            'password' => Hash::make('password'),
            'age' => 31,
            'gender' => 'male',
            'phone_number' => '2222222222',
            'bio' => 'Building things.',
            'email_verified_at' => now(),
        ]);

        $carol = User::create([
            'name' => 'Carol Singh',
            'username' => 'carol',
            'profile_name' => 'Carol',
            'email' => 'carol@chitchat.test',
            'password' => Hash::make('password'),
            'age' => 24,
            'gender' => 'female',
            'phone_number' => '3333333333',
            'email_verified_at' => now(),
        ]);

        // --- Private chat: Alice <-> Bob ---
        $privateChat = Chat::create(['type' => 'private', 'created_by' => $alice->id]);
        ChatMember::insert([
            ['chat_id' => $privateChat->id, 'user_id' => $alice->id, 'role' => 'member', 'joined_at' => now()->subDays(3), 'created_at' => now(), 'updated_at' => now()],
            ['chat_id' => $privateChat->id, 'user_id' => $bob->id, 'role' => 'member', 'joined_at' => now()->subDays(3), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $m1 = Message::create(['chat_id' => $privateChat->id, 'sender_id' => $alice->id, 'message_type' => 'text', 'message_content' => 'Hey Bob! Are we still on for the demo tomorrow?']);
        $m2 = Message::create(['chat_id' => $privateChat->id, 'sender_id' => $bob->id, 'message_type' => 'text', 'message_content' => 'Yep, 10am works. I\'ll bring the slides.']);
        $privateChat->update(['last_message_id' => $m2->id]);

        // --- Group chat: Project Phoenix ---
        $group = Chat::create([
            'type' => 'group',
            'name' => 'Project Phoenix',
            'description' => 'Coordination for the Phoenix relaunch.',
            'created_by' => $alice->id,
        ]);
        ChatMember::insert([
            ['chat_id' => $group->id, 'user_id' => $alice->id, 'role' => 'admin', 'joined_at' => now()->subDays(5), 'created_at' => now(), 'updated_at' => now()],
            ['chat_id' => $group->id, 'user_id' => $bob->id, 'role' => 'member', 'joined_at' => now()->subDays(5), 'created_at' => now(), 'updated_at' => now()],
            ['chat_id' => $group->id, 'user_id' => $carol->id, 'role' => 'member', 'joined_at' => now()->subDays(2), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $gm1 = Message::create(['chat_id' => $group->id, 'sender_id' => $alice->id, 'message_type' => 'text', 'message_content' => 'Welcome to Project Phoenix everyone 🎉']);
        Message::create(['chat_id' => $group->id, 'sender_id' => $bob->id, 'message_type' => 'text', 'message_content' => 'Excited to get started!']);
        $gm3 = Message::create(['chat_id' => $group->id, 'sender_id' => $carol->id, 'message_type' => 'text', 'message_content' => 'Joining a bit late but glad to be here.']);
        $group->update(['last_message_id' => $gm3->id]);

        $this->command->info('Seeded: admin@chitchat.test, alice@chitchat.test, bob@chitchat.test, carol@chitchat.test (all password: "password")');
    }
}
