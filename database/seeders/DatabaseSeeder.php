<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * ユーザー・勤怠・休憩の初期データを登録する。
     *
     * @return void
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            AttendanceSeeder::class,
        ]);
    }
}
