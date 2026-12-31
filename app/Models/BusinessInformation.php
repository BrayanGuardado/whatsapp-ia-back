<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('business_information')]
#[Fillable(['topic', 'content'])]
class BusinessInformation extends Model
{
    //
}
