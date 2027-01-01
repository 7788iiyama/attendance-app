<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProposalBreak extends Model
{
    protected $fillable = [
        'break_ind',
        'break_out',
    ];

    // create()やupdate()で、まとめて保存してよいカラム
    // application_idは、$application->proposalBreaks()->create()で保存すると自動で入るため書かない
    public function application()
    {
        // ProposalBreak(申請された休憩)とApplication(修正申請)は多:1
        return $this->belongsTo(Application::class);
    }
}
