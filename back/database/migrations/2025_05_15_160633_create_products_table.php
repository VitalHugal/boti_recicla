<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->max(255);
            $table->integer('credit');
            $table->integer('qtd');
            $table->timestamps();
        });

        DB::table('products')->insert([
            // PRODUTOS DA CASA
            ['name' => mb_strtoupper('Perfume Brisa Verde'), 'credit' => '224', 'qtd' => '100', 'created_at' => now()],
            ['name' => mb_strtoupper('Sabonete Líquido Uva'), 'credit' => '224', 'qtd' => '75', 'created_at' => now()],
            ['name' => mb_strtoupper('Sabonete Líquido Ameixa'), 'credit' => '224', 'qtd' => '75', 'created_at' => now()],
            ['name' => mb_strtoupper('Sabonete Líquido Quinoa'), 'credit' => '224', 'qtd' => '75', 'created_at' => now()],
            ['name' => mb_strtoupper('Creme Hidratante Vitamina C'), 'credit' => '224', 'qtd' => '75', 'created_at' => now()],

            // PRODUTOS PARCEIROS
            ['name' => mb_strtoupper('Colar Artesanal Semente'), 'credit' => '384', 'qtd' => '100', 'created_at' => now()],
            ['name' => mb_strtoupper('Mochila de Material Reciclado'), 'credit' => '576', 'qtd' => '50', 'created_at' => now()],
            ['name' => mb_strtoupper('Luminária de Pedra'), 'credit' => '960', 'qtd' => '20', 'created_at' => now()],

            // MÉDIA TIRAGEM
            ['name' => mb_strtoupper('Colar Autoral Peixe Dourado'), 'credit' => '4096', 'qtd' => '2', 'created_at' => now()],
            ['name' => mb_strtoupper('Colar Autoral Peixe Prata'), 'credit' => '4096', 'qtd' => '2', 'created_at' => now()],
            ['name' => mb_strtoupper('Vaso de Cerâmica Vento'), 'credit' => '3200', 'qtd' => '1', 'created_at' => now()],
            ['name' => mb_strtoupper('Vaso de Cerâmica Pomba'), 'credit' => '3840', 'qtd' => '1', 'created_at' => now()],

            // EXPERIÊNCIAS
            ['name' => mb_strtoupper('Corte de Cabelo em Salão Parceiro'), 'credit' => '896', 'qtd' => '30', 'created_at' => now()],
            ['name' => mb_strtoupper('Adote uma Árvore'), 'credit' => '224', 'qtd' => '60', 'created_at' => now()],

            // ICÔNICOS
            ['name' => mb_strtoupper('Fone de Ouvido Bluetooth'), 'credit' => '9600', 'qtd' => '3', 'created_at' => now()],
            ['name' => mb_strtoupper('Prancha de Surfe'), 'credit' => '25600', 'qtd' => '1', 'created_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
