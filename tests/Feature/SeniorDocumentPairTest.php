<?php

namespace Tests\Feature;

use App\Services\RequirementDocuments;
use App\Services\SeniorFiles;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** An ID's front and back are one entry in the admin lists and open together on one page. */
class SeniorDocumentPairTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('seniors', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('barangay_id')->nullable(), $t->string('first_name'), $t->string('middle_name')->nullable(),
            $t->string('last_name'), $t->string('osca_id_no')->nullable(), $t->string('status')->default('Approved')]);
        Schema::create('senior_documents', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->string('doc_type'), $t->string('file_path')->nullable()]);

        DB::table('barangays')->insert(['id' => 8, 'name' => 'Alcadesma']);
        DB::table('seniors')->insert(['id' => 1, 'barangay_id' => 8, 'first_name' => 'Minda', 'last_name' => 'Nisperos', 'osca_id_no' => '5608']);
        foreach ([
            [1, 'ID Photo', 'documents/photos/face.jpg'],
            [2, 'Valid ID - Senior Citizens ID (OSCA)', 'documents/valid_ids/osca-front.jpg'],
            [3, 'Valid ID - Senior Citizens ID (OSCA) (back)', 'documents/valid_ids/osca-back.jpg'],
            [4, 'Valid ID - SSS ID', 'documents/valid_ids/sss-front.jpg'],
            [5, 'Valid ID - SSS ID (back)', 'documents/valid_ids/sss-back.jpg'],
        ] as [$id, $type, $path]) {
            DB::table('senior_documents')->insert(['id' => $id, 'senior_id' => 1, 'doc_type' => $type, 'file_path' => $path]);
            Storage::disk(SeniorFiles::DISK)->put($path, 'img');
        }
    }

    public function test_front_and_back_become_one_entry(): void
    {
        $pairs = RequirementDocuments::pairSides(DB::table('senior_documents')->orderBy('id')->get());

        $this->assertSame(['ID Photo', 'Valid ID - Senior Citizens ID (OSCA)', 'Valid ID - SSS ID'], $pairs->pluck('doc_type')->all());
        $this->assertNull($pairs[0]->back);
        $this->assertSame(3, $pairs[1]->back->id);
        $this->assertSame(5, $pairs[2]->back->id);
    }

    public function test_admin_opens_both_sides_on_one_page(): void
    {
        $page = $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->get(route('admin.seniors.documents.view', ['id' => 1, 'document' => 4]))->assertOk();

        $page->assertSee('Valid ID - SSS ID')->assertSee('Front and back')
            ->assertSee(e(SeniorFiles::url('documents/valid_ids/sss-front.jpg')), false)
            ->assertSee(e(SeniorFiles::url('documents/valid_ids/sss-back.jpg')), false)
            ->assertDontSee(e(SeniorFiles::url('documents/valid_ids/osca-front.jpg')), false);

        // Opening the back's id shows the same pair; another senior's document is not found.
        $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->get(route('admin.seniors.documents.view', ['id' => 1, 'document' => 5]))->assertOk()->assertSee('Valid ID - SSS ID');
        $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->get(route('admin.seniors.documents.view', ['id' => 1, 'document' => 99]))->assertNotFound();
    }

    public function test_admin_picks_which_documents_to_edit(): void
    {
        $session = ['role' => 'head_admin', 'admin_id' => 1];

        // Nothing is loaded until documents are picked; a card's front and back are one choice.
        $this->withoutMiddleware()->withSession($session)->get(route('admin.seniors.documents', 1))->assertOk()
            ->assertSee('Documents to Edit')->assertSee('Choose the documents to edit')
            ->assertSee('value="2-3"', false)->assertSee('Front &amp; back', false)
            ->assertDontSee('"key":"d2"', false);

        $this->withoutMiddleware()->withSession($session)->get(route('admin.seniors.documents', ['id' => 1, 'docs' => ['4-5']]))->assertOk()
            ->assertSee('"key":"d4"', false)->assertSee('"key":"d5"', false)
            ->assertDontSee('"key":"d2"', false)->assertDontSee('"key":"d1"', false);

        $this->withoutMiddleware()->withSession($session)->get(route('admin.seniors.documents', ['id' => 1, 'all' => 1]))->assertOk()
            ->assertSee('"key":"d1"', false)->assertSee('"key":"d5"', false);
    }
}
