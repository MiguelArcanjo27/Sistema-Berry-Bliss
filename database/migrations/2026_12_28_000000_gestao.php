<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('users', fn(Blueprint $t)=>$t->string('perfil',10)->default('operador'));
  foreach(['clientes'=>['cpf_cnpj'],'fornecedores'=>['cnpj','contato']] as $n=>$extra)
   Schema::create($n,function(Blueprint $t)use($extra){$t->id();$t->string('nome');foreach([...$extra,'telefone','email','endereco'] as $c)$t->string($c)->nullable();});
  Schema::create('produtos',function(Blueprint $t){$t->id();$t->string('nome');foreach(['barcode','sku','categoria','unidade'] as $c)$t->string($c,40)->nullable();
   $t->decimal('custo',10,2)->default(0);$t->decimal('venda',10,2);$t->decimal('estoque',10,3)->default(0);$t->decimal('minimo',10,3)->default(0);
   $t->foreignId('fornecedor_id')->nullable()->constrained('fornecedores');$t->boolean('ativo')->default(true);});
  Schema::create('caixas',function(Blueprint $t){$t->id();$t->boolean('aberto')->nullable()->unique();$t->decimal('abertura',10,2);$t->decimal('valor_real',10,2)->nullable();$t->text('obs')->nullable();$t->dateTime('aberto_em');$t->dateTime('fechado_em')->nullable();});
  Schema::create('vendas',function(Blueprint $t){$t->id();$t->foreignId('caixa_id')->constrained('caixas');$t->string('cliente')->nullable();
   foreach(['subtotal','desconto','total','pago','troco'] as $c)$t->decimal($c,10,2);$t->string('forma',10);$t->string('status',10)->default('concluida');$t->dateTime('criada');});
  Schema::create('venda_itens',function(Blueprint $t){$t->id();$t->foreignId('venda_id')->constrained('vendas');$t->foreignId('produto_id')->constrained('produtos');$t->decimal('qtd',10,3);$t->decimal('preco',10,2);});
  Schema::create('movimentos',function(Blueprint $t){$t->id();$t->foreignId('produto_id')->constrained('produtos');$t->string('tipo',10);foreach(['qtd','antes','depois'] as $c)$t->decimal($c,10,3);$t->string('ref');$t->dateTime('criado');});
 }
};
