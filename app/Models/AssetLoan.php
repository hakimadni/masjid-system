<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AssetLoan extends Model {
    protected $fillable = ['asset_id', 'lender_mosque_id', 'borrower_mosque_id', 'start_date', 'end_date', 'status', 'notes'];
    public function asset() { return $this->belongsTo(Asset::class); }
    public function lender() { return $this->belongsTo(Mosque::class, 'lender_mosque_id'); }
    public function borrower() { return $this->belongsTo(Mosque::class, 'borrower_mosque_id'); }
}