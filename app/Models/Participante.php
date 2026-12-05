<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Participante extends Model
{
    protected $fillable = [
        'user_id','solicitud_id','nombre','apellido','ciudad','usuario','numero_rifa','categoria'
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function solicitud() { return $this->belongsTo(Solicitud::class); }
}
