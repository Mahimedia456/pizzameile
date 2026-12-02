<?php
// Standalone smoke test, NOT a substitute for php artisan test.
function collect(array $values): object {return new class($values) {public function __construct(private array $values) {} public function only(array $keys): self {return new self(array_intersect_key($this->values,array_flip($keys)));} public function all(): array {return $this->values;}};}
require __DIR__.'/../../backend/app/Http/Controllers/OrderController.php';
$controller=new App\Http\Controllers\OrderController();
$method=new ReflectionMethod($controller,'summary');
foreach([1,'1',true,0,'0',false] as $flag){$row=(object)['public_id'=>'test','is_demo'=>$flag,'subtotal_cents'=>'2900','discount_cents'=>'290','total_cents'=>'2610','request_hash'=>'private'];$out=$method->invoke($controller,$row);if($out['is_demo']!==(bool)$flag || $out['subtotal_cents']!==2900 || $out['discount_cents']!==290 || $out['total_cents']!==2610 || isset($out['request_hash'])){throw new RuntimeException('Serializer check failed');}}
echo "PM06 serializer: 6 cases passed (isolated smoke test).\n";
