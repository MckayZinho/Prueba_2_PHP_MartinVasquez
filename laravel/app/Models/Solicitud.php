<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Solicitud extends Model
{
    protected $table = 'solicitudes';

    protected $fillable = [
        'user_id','nombre','apellido','ciudad','usuario','cantidad',
        'precio_unitario','total','comprobante','numeros','estado','fecha_revision'
    ];

    protected $casts = [
        'numeros' => 'array',
        'fecha_revision' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
