<?php

namespace Tests\Feature;

use App\Models\Board;
use App\Models\BoardList;
use App\Models\Card;
use App\Models\CardAttachment;
use App\Models\Claim;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Memo;
use App\Models\ModuleUser;
use App\Models\User;
use App\Services\UploadStorage;
use Database\Seeders\LeaveTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Anggota fail yang meniru tingkah laku Windows: getRealPath() = false. */
class NoRealPathUploadedFile extends UploadedFile
{
    public function getRealPath(): string|false
    {
        return false;
    }

    public function guessExtension(): ?string
    {
        $extension = strtolower(pathinfo($this->getClientOriginalName(), PATHINFO_EXTENSION));

        return $extension !== '' ? $extension : null;
    }
}

/** Fail yang pathname()-nya tidak boleh dibaca langsung. */
class UnreadableUploadedFile extends UploadedFile
{
    public function getPathname(): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'layersoft-missing-'.Str::uuid()->toString().'.pdf';
    }
}

class UploadStorageTest extends TestCase
{
    use RefreshDatabase;

    private function grantModule(User $user, string $module): void
    {
        ModuleUser::updateOrCreate(
            ['user_id' => $user->id, 'module' => $module],
            ['can_view' => true]
        );
    }

    /** @var array<int, UploadedFile> */
    private array $fakeFiles = [];

    private function withNoRealPath(string $name, string $mime = 'application/pdf'): NoRealPathUploadedFile
    {
        $fake = UploadedFile::fake()->create($name, 100, $mime);
        $this->fakeFiles[] = $fake;

        return new NoRealPathUploadedFile($fake->getPathname(), $name, $mime, null, true);
    }

    public function test_store_normal_file_uses_uuid_and_keeps_valid_extension(): void
    {
        Storage::fake('local');

        $path = app(UploadStorage::class)->store(
            UploadedFile::fake()->create('note.pdf', 10, 'application/pdf'),
            'leave-attachments'
        );

        $this->assertMatchesRegularExpression(
            '#^leave-attachments/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.pdf$#',
            $path
        );
        Storage::disk('local')->assertExists($path);
    }

    public function test_store_succeeds_when_get_real_path_returns_false(): void
    {
        Storage::fake('local');

        $file = $this->withNoRealPath('mc.pdf');
        $this->assertFalse($file->getRealPath());

        $path = app(UploadStorage::class)->store($file, 'claim-receipts');

        $this->assertStringStartsWith('claim-receipts/', $path);
        $this->assertStringEndsWith('.pdf', $path);
        Storage::disk('local')->assertExists($path);
    }

    public function test_unreadable_file_throws_translated_validation_exception(): void
    {
        Storage::fake('local');
        Log::spy();

        $real = UploadedFile::fake()->create('broken.pdf', 10, 'application/pdf');
        $this->fakeFiles[] = $real;
        $file = new UnreadableUploadedFile($real->getPathname(), 'broken.pdf');

        try {
            app(UploadStorage::class)->store($file, 'memos');
            $this->fail('Fail yang tidak boleh dibaca sepatutnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame(__('uploads.unreadable_file'), $exception->errors()['file'][0]);
        }

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_module_upload_flows_still_pass_without_real_path(): void
    {
        Storage::fake('local');
        Notification::fake();

        // Cuti MC dengan lampiran.
        $this->seed(LeaveTypeSeeder::class);
        $staff = User::factory()->create();
        $this->grantModule($staff, 'leave');
        $this->grantModule($staff, 'claim');
        $mc = LeaveType::where('code', 'MC')->firstOrFail();

        $this->actingAs($staff)->post(route('leave.store'), [
            'leave_type_id' => $mc->id,
            'start_date' => '2026-12-21',
            'end_date' => '2026-12-21',
            'reason' => 'Demam',
            'attachment' => $this->withNoRealPath('mc.pdf'),
        ])->assertRedirect(route('modules.leave'));

        $leave = LeaveRequest::firstOrFail();
        Storage::disk('local')->assertExists($leave->attachment_path);

        // Tuntutan dengan resit.
        $this->actingAs($staff)->post(route('claims.store'), [
            'title' => 'Resit Perjalanan',
            'claim_date' => '2026-12-16',
            'items' => [[
                'description' => 'Tol',
                'amount' => '12.50',
                'receipt' => $this->withNoRealPath('resit.pdf'),
            ]],
        ])->assertRedirect();

        $claim = Claim::firstOrFail();
        Storage::disk('local')->assertExists($claim->items->first()->receipt_path);

        // Muat naik memo.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.memos.store'), [
            'mode' => 'upload',
            'ref_no' => 'LYSM/MEMO/2026/900',
            'title' => 'Memo Upload Storage',
            'memo_date' => '2026-12-16',
            'category' => 'HR',
            'description' => 'Ujian storan',
            'file' => $this->withNoRealPath('memo.pdf'),
        ])->assertRedirect();

        $memo = Memo::firstOrFail();
        Storage::disk('local')->assertExists($memo->file_path);

        // Lampiran kad projek.
        $owner = User::factory()->create();
        $this->grantModule($owner, 'project');
        $board = Board::create([
            'name' => 'Upload Board',
            'description' => null,
            'color' => 'brand',
            'owner_id' => $owner->id,
            'is_archived' => false,
        ]);
        $board->members()->attach($owner->id, ['role' => 'owner']);
        $list = BoardList::create(['board_id' => $board->id, 'name' => 'To Do', 'position' => 0, 'is_archived' => false]);
        $card = Card::create([
            'board_list_id' => $list->id,
            'title' => 'Card with file',
            'position' => 0,
            'created_by' => $owner->id,
        ]);

        $response = $this->actingAs($owner)->postJson(route('projects.cards.attachments.store', $card), [
            'file' => $this->withNoRealPath('card.pdf'),
        ])->assertOk();

        $attachment = CardAttachment::findOrFail($response->json('card.attachments.0.id'));
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertStringStartsWith('project-attachments/'.$board->id.'/', $attachment->path);
    }
}
