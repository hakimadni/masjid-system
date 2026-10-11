<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CollaborationClaim extends Model {
    protected $fillable = ['pool_id', 'requesting_mosque_id', 'amount_requested', 'status'];
    public function pool() { return $this->belongsTo(CollaborationPool::class, 'pool_id'); }
    public function requestingMosque() { return $this->belongsTo(Mosque::class, 'requesting_mosque_id'); }
}