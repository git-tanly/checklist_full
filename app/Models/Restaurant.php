<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Restaurant extends Model
{
    protected $connection = 'mysql';

    protected $tabel = 'restaurants';

    //
    protected $fillable = [
        'code',
        'name',
    ];

    public function dailyReports()
    {
        return $this->hasMany(DailyReport::class);
    }

    public function upsellingItems()
    {
        return $this->hasMany(UpsellingItem::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function users()
    {
        // return $this->belongsToMany(LocalUser::class, 'restaurant_user')->withTimestamps();
        return $this->belongsToMany(User::class, 'restaurant_user', 'restaurant_id', 'user_id');
    }

    public function checklistSections()
    {
        return $this->hasMany(ChecklistSection::class);
    }

    public function checklistSubmissions()
    {
        return $this->hasMany(ChecklistSubmission::class);
    }

    public function checklistBuffetChecks()
    {
        return $this->hasMany(ChecklistBuffetCheck::class);
    }
}
