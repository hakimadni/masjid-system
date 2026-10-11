<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CollaborationPool extends Model {
    protected $fillable = ['mosque_id', 'type', 'title', 'surplus_amount', 'distributed_amount', 'unit', 'status'];
    public function mosque() { return $this->belongsTo(Mosque::class); }
    public function claims() { return $this->hasMany(CollaborationClaim::class, 'pool_id'); }
}