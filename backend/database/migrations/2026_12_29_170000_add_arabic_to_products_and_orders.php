<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* For the Arabic website: product names and descriptions in Arabic (edited in
   the dashboard from now on), and the language each order was placed in, so
   its emails are in that language. */
return new class extends Migration
{
    /* slug => [tray's name, mini's name, description of both], approved by Yara. */
    private const ARABIC = [
        'creme' => ['لييرد كريم', 'ميني كريم', '<strong>كريمة هايشة وغنية</strong> في نفس الوقت، طبقات مع <strong>بسكوت ماما البيتي</strong>. صعب حد يقف عند أول معلقة.'],
        'halawa' => ['لييرد حلاوة', 'ميني حلاوة', '<strong>الحلاوة عمايل إيدينا</strong>، في كريمة فيها لمسة قهوة لايقة عليها جدًا، مع <strong>بسكوت ماما البيتي</strong>، وفوقهم حلاوة شعر وفستق. طعم عارفينه من زمان، بس مختلف.'],
        'dulce' => ['لييرد دولسي دي ليتشي', 'ميني دولسي دي ليتشي', '<strong>كريمة دولسي دي ليتشي</strong> دهبية وغنية، فيها لمسة قهوة خفيفة، وفوقها مكسرات مكرملة. اسمها طويل، بس بتخلص بسرعة.'],
        'pistachio' => ['لييرد فستق', 'ميني فستق', '<strong>كريمة فستق ناعمة</strong>، وفوقها شوكولاتة بيضا وفستق مجروش.'],
    ];

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('name_ar')->nullable()->after('name');
            $table->text('description_ar')->nullable()->after('description');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('locale', 5)->default('en')->after('status');
        });

        foreach (self::ARABIC as $slug => [$trayName, $miniName, $description]) {
            DB::table('products')->where('slug', $slug)->update(['name_ar' => $trayName, 'description_ar' => $description]);
            DB::table('products')->where('slug', "mini-{$slug}")->update(['name_ar' => $miniName, 'description_ar' => $description]);
        }
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['name_ar', 'description_ar']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('locale'));
    }
};
