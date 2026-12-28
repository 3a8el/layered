<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Product text that has to change together with this release (live products
 * are in the database, not in the code):
 * - the Dulce de Leche slugs were spelled "dolce"
 * - "Créme" is spelled "Crème"
 * - every biscuit has eggs and the halawa has tahini, so the allergens said
 *   too little. Only the old standard line is replaced, never a custom one.
 */
return new class extends Migration
{
    private const SLUGS = ['dolce' => 'dulce', 'mini-dolce' => 'mini-dulce'];

    public function up(): void
    {
        foreach (self::SLUGS as $old => $new) {
            if (DB::table('products')->where('slug', $new)->doesntExist()) {
                DB::table('products')->where('slug', $old)->update(['slug' => $new]);
            }
        }

        foreach (['Layered', 'Mini'] as $size) {
            DB::table('products')->where('name', "{$size} Créme")->update(['name' => "{$size} Crème"]);
        }

        $old = 'contains dairy, nuts and gluten';
        DB::table('products')->where('allergens', $old)->whereIn('slug', ['halawa', 'mini-halawa'])
            ->update(['allergens' => 'contains dairy, eggs, nuts, sesame and gluten']);
        DB::table('products')->where('allergens', $old)
            ->update(['allergens' => 'contains dairy, eggs, nuts and gluten']);
    }

    public function down(): void
    {
        // The spelling and allergen corrections stay; only the slugs matter to the code.
        foreach (self::SLUGS as $old => $new) {
            DB::table('products')->where('slug', $new)->update(['slug' => $old]);
        }
    }
};
