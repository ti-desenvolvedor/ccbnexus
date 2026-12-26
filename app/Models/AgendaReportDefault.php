<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configuração padrão do relatório da agenda de uma regional ou de uma administração.
 */
class AgendaReportDefault extends Model
{
    protected $fillable = ['regional_id', 'administration_id', 'settings', 'updated_by'];

    protected $casts = ['settings' => 'array'];
}
