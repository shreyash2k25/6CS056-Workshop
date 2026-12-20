<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        $admin = User::where('role', 'admin')->first();

        $user = User::where('role', 'user')->first()
            ?? User::create([
                'name' => 'Demo User',
                'email' => 'demo@example.com',
                'password' => 'Demo@1234',
            ]);

        $adminCourses = [
            ['Laravel Basics', 'Introduction to Laravel and MVC', 8, 5000, 'Easy'],
            ['Advanced PHP', 'OOP, namespaces and Composer', 10, 7500, 'Hard'],
            ['Database Design with MySQL', 'Tables, keys and queries', 6, 4500, 'Medium'],
        ];

        $userCourses = [
            ['JavaScript Essentials', 'Variables, functions and the DOM', 8, 5500, 'Easy'],
            ['Web Design with HTML and CSS', 'Layouts and responsive pages', 6, 4000, 'Easy'],
            ['Python for Beginners', 'Basic programming with Python', 12, 6000, 'Medium'],
        ];

        foreach ([[$admin, $adminCourses], [$user, $userCourses]] as [$owner, $courses]) {
            foreach ($courses as [$name, $description, $duration, $fee, $difficulty]) {
                $owner->courses()->firstOrCreate(
                    ['name' => $name],
                    [
                        'description' => $description,
                        'duration' => $duration,
                        'fee' => $fee,
                        'difficulty' => $difficulty,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
