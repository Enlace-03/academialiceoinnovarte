<?php

use App\Livewire\Agenda\AgendaPage;
use App\Livewire\Community\ForumIndex;
use App\Livewire\Community\ForumShow;
use App\Livewire\Community\StaffPostShow;
use App\Livewire\Community\TableIndex;
use App\Modules\Community\Models\CommunityAttachment;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Models\StaffPostReply;
use App\Modules\Project\Support\ProjectVisibility;
use App\Modules\Project\Models\Resource;
use App\Modules\Project\Models\Project;
use App\Livewire\Project\ProjectSubmissions;
use App\Livewire\Project\ProjectIndex;
use App\Livewire\Project\ProjectForm;
use App\Livewire\Assessment\RubricShow;
use App\Livewire\Assessment\RubricIndex;
use App\Livewire\Assessment\RubricForm;
use App\Livewire\Assessment\EvaluateSubmission;
use App\Livewire\Assessment\EvaluateIndex;
use App\Livewire\Assessment\AssessmentHome;
use App\Http\Middleware\SandboxPrivateFileResponse;
use App\Livewire\Parent\ChildEvidenceShow;
use App\Livewire\Parent\ChildFieldProjects;
use App\Livewire\Parent\ChildProfile;
use App\Livewire\Parent\ChildProjects;
use App\Livewire\Parent\ChildProjectShow;
use App\Livewire\Parent\ChildThinkingFields;
use App\Livewire\Shared\CalendarPage;
use App\Livewire\Shared\Gallery;
use App\Livewire\Shared\Login;
use App\Livewire\Shared\MyProfile;
use App\Livewire\Shared\PortalHome;
use App\Livewire\Student\MyProjects;
use App\Livewire\Student\ProjectShow;
use App\Models\User;
use App\Modules\Assessment\Models\EvaluationAttachment;
use App\Modules\Assessment\Models\ReportCard;
use App\Modules\Assessment\Models\SubmissionAttachment;
use App\Livewire\Chat\ChatPage;
use App\Livewire\Chat\ChatSupervision;
use App\Modules\Community\Models\ChatMessage;
use App\Modules\Community\Models\DirectMessage;
use App\Modules\Community\Models\PrivateChatMessage;
use App\Modules\Community\Support\ChatAccess;
use App\Modules\Community\Models\ForumPostPhoto;
use App\Modules\Community\Models\GalleryPhoto;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Library\Models\LibraryItem;
use App\Livewire\Directory\GroupDirectory;
use App\Livewire\Directory\StudentProfileShow;
use App\Livewire\Directory\TeacherDirectory;
use App\Livewire\Directory\TeacherProfileShow;
use App\Livewire\Library\LibraryHome;
use App\Livewire\Library\LibraryItemShow;
use App\Livewire\Library\LibraryList;
use App\Livewire\Library\ReviewQueue;
use App\Livewire\Library\CycleResources;
use App\Livewire\Library\EvaluationSystem;
use App\Livewire\Library\LearningGoals;
use App\Livewire\Library\OfficialDocuments;
use App\Modules\Identity\Actions\EndStudentSessionAction;
use App\Modules\Identity\Actions\GrantStudentSessionAction;
use App\Modules\Institution\Models\Group;
use App\Modules\Shared\Support\SafeDownloadName;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Panel fuera de Filament (Hito 3b-0): login mínimo compartido, guard web
// estándar de Laravel. No colisiona con /admin ni /academia — Filament
// gestiona sus propias rutas/middleware de panel, pero comparte el mismo
// guard 'web', así que la sesión es una sola en todo el sitio; cada panel
// decide qué mostrar según canAccessPanel()/Policies, no según un guard
// distinto.
Route::get('/login', Login::class)->middleware('guest')->name('login');

// Bienvenida (Figma "Plataforma Innovartec"): solo invitados; con sesión
// activa el guard 'guest' redirige al portal.
Route::view('/bienvenida', 'welcome')->middleware('guest')->name('welcome');
Route::view('/bienvenida/mision-y-vision', 'welcome-mission')->middleware('guest')->name('welcome.mission');

/**
 * Mismo botón, mismo endpoint, para cierre normal (cuenta propia) y para
 * "Terminar clase" (sesión entregada, Hito 3b-2) — la vista decide el texto
 * según session('active_grant_id'); esta ruta solo necesita, además del
 * logout de siempre, cerrar la entrega activa si la hay (ended_at = now()),
 * ANTES de invalidar la sesión (session('active_grant_id') deja de existir
 * después de invalidate()).
 */
Route::post('/logout', function () {
    $grantId = session('active_grant_id');

    if ($grantId !== null) {
        app(EndStudentSessionAction::class)->execute($grantId);
    }

    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

/**
 * "Entregar sesión" (Hito 3b-2): a propósito una página plana con un
 * <form> HTML normal, NADA de Livewire/Filament en el paso que cambia de
 * identidad. Probado en Chrome de forma reproducible: al hacer el
 * auth-switch (Auth::loginUsingId) desde dentro de un action() de Filament
 * -- incluso separándolo en dos pasos con successRedirectUrl() -- el
 * navegador queda "mid-navigation" varios segundos y termina de vuelta en
 * /academia con 403, en vez de aterrizar en /mis-proyectos. El servidor SÍ
 * ejecuta todo correctamente (la entrega queda registrada, el auth sí
 * cambia) — el problema es puramente el manejo de la redirección en el
 * cliente cuando cruza de la SPA de Filament hacia una app Livewire
 * completamente distinta a mitad de cambio de identidad. Un <form
 * method="POST"> normal, con una respuesta redirect() de Laravel corriente,
 * no tiene ese problema: es exactamente lo mismo que ya hace /logout.
 */
Route::get('/academia/grupos/{group}/entregar-sesion', function (Group $group) {
    Gate::authorize('create', [ChatMessage::class, $group]);

    $students = User::role('student')
        ->where('group_id', $group->id)
        ->where('is_active', true)
        ->orderBy('name')
        ->get(['id', 'name']);

    return view('academic.grant-session', ['group' => $group, 'students' => $students]);
})->middleware('auth')->name('academic.group-sessions.create');

Route::post('/academia/grupos/{group}/entregar-sesion', function (Group $group) {
    Gate::authorize('create', [ChatMessage::class, $group]);

    $data = request()->validate(['student_id' => ['required', 'integer', 'exists:users,id']]);
    $student = User::findOrFail($data['student_id']);

    abort_unless($student->hasRole('student') && $student->group_id === $group->id && $student->is_active, 422);

    app(GrantStudentSessionAction::class)->execute(
        auth()->user(), $student, $group, request()->ip(), request()->userAgent()
    );

    return redirect()->route('student.projects.index');
})->middleware('auth')->name('academic.group-sessions.store');

Route::get('/', PortalHome::class)->middleware(['auth', 'expire-delivered-session'])->name('portal.home');

/**
 * Galería (estudiante y acudiente, sin distinción de rol a nivel de ruta --
 * mismo criterio que portal.home): la audiencia real se resuelve dentro del
 * componente vía GalleryPostPolicy. Las dos rutas de abajo sirven el
 * archivo físico de cada foto individual -- disco 'local' (privado) a
 * propósito, nunca 'public': una publicación de un ciclo no debe ser
 * accesible por URL directa desde otro ciclo aunque alguien la adivine, el
 * mismo aislamiento que ya exige canAccessProject() en el resto de la app.
 * Gate::authorize('view', $photo->post) es la misma Policy que gobierna si
 * el post aparece en el listado -- un solo punto de verdad.
 */
Route::get('/galeria', Gallery::class)->middleware(['auth', 'expire-delivered-session'])->name('portal.gallery');

Route::get('/galeria/fotos/{photo:uuid}', function (GalleryPhoto $photo) {
    Gate::authorize('view', $photo->post);

    return Storage::disk($photo->file_disk)->response($photo->file_path);
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('gallery.photos.show');

/** Agenda estudiantil: docentes, directivos, estudiantes y acudientes. */
Route::middleware(['auth', 'expire-delivered-session'])->group(function () {
    Route::get('/agenda', AgendaPage::class)->name('portal.agenda');
    Route::get('/agenda/{uuid}', AgendaPage::class)->whereUuid('uuid')->name('portal.agenda.show');
});

/** Chat: los cuatro roles. */
Route::middleware(['auth', 'expire-delivered-session'])->group(function () {
    Route::get('/chat', ChatPage::class)->name('portal.chat');
    Route::get('/chat/supervision', ChatSupervision::class)->name('portal.chat.supervision');
    Route::get('/chat/supervision/{type}/{key}', ChatSupervision::class)->whereIn('type', ChatSupervision::TYPES)->name('portal.chat.supervision.show');
    Route::get('/chat/{type}/{key}', ChatPage::class)->whereIn('type', ChatPage::TYPES)->name('portal.chat.show');
});

/** Foros y mesas. La ruta de adjuntos va antes que la de un hilo. */
Route::middleware(['auth', 'expire-delivered-session'])->group(function () {
    Route::get('/foros', ForumIndex::class)->name('portal.forums');

    Route::get('/foros/adjuntos/{attachment:uuid}', function (CommunityAttachment $attachment) {
        $owner = $attachment->attachable;
        abort_if($owner === null || $attachment->file_path === null, 404);

        if ($owner instanceof DirectMessage || $owner instanceof ChatMessage || $owner instanceof PrivateChatMessage) {
            abort_unless(ChatAccess::seesMessage(auth()->user(), $owner), $owner->is_hidden ? 404 : 403);
        } else {
            Gate::authorize('view', match (true) {
                $owner instanceof StaffPostReply => $owner->post ?? abort(404),
                default => $owner,
            });
        }

        if ($owner instanceof StaffPostReply && $owner->is_hidden) {
            abort(404);
        }

        $disk = Storage::disk($attachment->file_disk);

        return $attachment->type === 'document'
            ? $disk->download($attachment->file_path, SafeDownloadName::for($attachment->original_filename))
            : $disk->response($attachment->file_path);
    })->middleware(SandboxPrivateFileResponse::class)->name('community.attachments.show');

    Route::get('/foros/directivos/{post:uuid}', StaffPostShow::class)->name('portal.staff-posts.show');
    Route::get('/foros/{thread:uuid}', ForumShow::class)->name('portal.forums.show');
    Route::get('/mesas', TableIndex::class)->name('portal.tables');
    Route::get('/mesas/{thread:uuid}', ForumShow::class)->name('portal.tables.show');
});

Route::get('/foro/fotos/{photo:uuid}', function (ForumPostPhoto $photo) {
    Gate::authorize('view', $photo->post);

    return Storage::disk($photo->file_disk)->response($photo->file_path);
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('forum.photos.show');

/**
 * Adjuntos de entrega (Hito 3b-3), mismo criterio que gallery.photos.show /
 * forum.photos.show: disco 'local' (privado), autorización delegada 100% a
 * SubmissionPolicy::view() -- un solo punto de verdad, el mismo que decide
 * si la entrega aparece en la pantalla del estudiante o del docente. Solo
 * sirve adjuntos type=photo/document con archivo; uno type=link no tiene
 * file_path, nunca se navega a esta ruta para esos (se renderiza directo con
 * la url guardada).
 *
 * type=document se sirve con download() (Content-Disposition: attachment,
 * nombre saneado por Symfony's makeDisposition dentro del propio Laravel) en
 * vez de response() (inline) -- un PDF/docx/xlsx/pptx no tiene por qué
 * abrirse dentro del navegador, y el nombre real (original_filename) es más
 * útil al descargar que el basename generado al guardar. Las fotos siguen
 * exactamente igual que antes (inline, sin nombre explícito).
 */
Route::get('/entregas/adjuntos/{attachment:uuid}', function (SubmissionAttachment $attachment) {
    Gate::authorize('view', $attachment->submission);

    $disk = Storage::disk($attachment->file_disk);

    if ($attachment->type === 'document') {
        return $disk->download($attachment->file_path, SafeDownloadName::for($attachment->original_filename));
    }

    return $disk->response($attachment->file_path);
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('submissions.attachments.show');

/** Foto o documento de un evento del calendario. La foto se muestra; el documento se descarga. */
Route::get('/calendario/eventos/{event:uuid}/archivo', function (SchoolEvent $event) {
    Gate::authorize('view', $event);
    abort_if($event->file_path === null, 404);

    $disk = Storage::disk($event->file_disk);

    return $event->file_type === 'document'
        ? $disk->download($event->file_path, SafeDownloadName::for($event->original_filename))
        : $disk->response($event->file_path);
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('events.file');

Route::middleware(['auth', 'expire-delivered-session'])->prefix('biblioteca')->group(function () {
    Route::get('/', LibraryHome::class)->name('portal.library');
    Route::get('/por-revisar', ReviewQueue::class)->name('portal.library.review');
    Route::get('/recurso/{item}', LibraryItemShow::class)->name('portal.library.show');
    Route::get('/{categoria}', LibraryList::class)->whereIn('categoria', ['documentos', 'videos', 'canciones', 'imagenes', 'links'])->name('portal.library.list');
});

Route::middleware(['auth', 'expire-delivered-session'])->group(function () {
    Route::get('/documentos/{seccion}', OfficialDocuments::class)->whereIn('seccion', ['institucionales', 'pedagogicos'])->name('portal.documents');
    Route::get('/recursos/{seccion}', CycleResources::class)->whereIn('seccion', ['abp', 'talleres', 'catedra'])->name('portal.resources');
    Route::get('/metas', LearningGoals::class)->name('portal.goals');
    Route::get('/metas/{item}', LibraryItemShow::class)->name('portal.goals.show');
    Route::get('/sistema-de-evaluacion', EvaluationSystem::class)->name('portal.evaluation');
    // Rúbricas, evaluación y proyectos del personal: decide la Policy, no el rol.
    Route::get('/evaluacion', AssessmentHome::class)->name('portal.assessment');
    Route::get('/evaluacion/rubricas', RubricIndex::class)->name('portal.rubrics');
    Route::get('/evaluacion/rubricas/crear', RubricForm::class)->name('portal.rubrics.create');
    Route::get('/evaluacion/rubricas/{rubric:uuid}/editar', RubricForm::class)->name('portal.rubrics.edit');
    Route::get('/evaluacion/rubricas/{rubric:uuid}', RubricShow::class)->name('portal.rubrics.show');
    Route::get('/evaluacion/evaluar', EvaluateIndex::class)->name('portal.evaluate');
    Route::get('/evaluacion/entregas/{submission:uuid}', EvaluateSubmission::class)->name('portal.evaluate.show');
    Route::get('/proyectos', ProjectIndex::class)->name('portal.projects');
    Route::get('/proyectos/crear', ProjectForm::class)->name('portal.projects.create');
    Route::get('/proyectos/{project:uuid}/editar', ProjectForm::class)->name('portal.projects.edit');
    Route::get('/proyectos/{project:uuid}/entregas', ProjectSubmissions::class)->name('portal.projects.submissions');
    // Directorio (directivos y docentes): la Policy decide quién entra.
    Route::get('/docentes', TeacherDirectory::class)->name('portal.teachers');
    Route::get('/docentes/{user:uuid}', TeacherProfileShow::class)->name('portal.teachers.show');
    Route::get('/grupos', GroupDirectory::class)->name('portal.groups');
    Route::get('/grupos/estudiantes/{user:uuid}', StudentProfileShow::class)->name('portal.students.show');
});

// Portada y materiales de un proyecto: disco privado.
Route::get('/proyectos/{project:uuid}/portada', function (Project $project) {
    abort_unless(ProjectVisibility::allows(auth()->user(), $project), 403);
    abort_if($project->cover_path === null || ! Storage::disk($project->cover_disk)->exists($project->cover_path), 404);

    return Storage::disk($project->cover_disk)->response($project->cover_path);
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('projects.cover');

Route::get('/proyectos/materiales/{resource:uuid}', function (Resource $resource) {
    $project = $resource->project ?? $resource->phase?->project;
    abort_if($project === null, 404);
    abort_unless(ProjectVisibility::allows(auth()->user(), $project), 403);
    abort_if(! $resource->hasFile() || ! Storage::disk($resource->file_disk)->exists($resource->file_path), 404);

    $disk = Storage::disk($resource->file_disk);

    return str_starts_with((string) $resource->mime_type, 'image/')
        ? $disk->response($resource->file_path)
        : $disk->download($resource->file_path, SafeDownloadName::for($resource->original_filename));
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('projects.material');

// Archivo de la biblioteca. response()->file() atiende peticiones por partes (Range):
// sin eso Safari y iPhone no reproducen ni adelantan las canciones.
Route::get('/biblioteca/recurso/{item:uuid}/archivo', function (LibraryItem $item) {
    Gate::authorize('view', $item);
    abort_if($item->file_path === null || ! Storage::disk('local')->exists($item->file_path), 404);

    $path = Storage::disk('local')->path($item->file_path);
    $inline = $item->isPdf() || str_starts_with((string) $item->mime_type, 'image/') || str_starts_with((string) $item->mime_type, 'audio/');

    return request()->boolean('descargar') || ! $inline
        ? response()->download($path, SafeDownloadName::for($item->fileNameFor(auth()->user())), ['Content-Type' => $item->mime_type])
        : response()->file($path, ['Content-Type' => $item->mime_type]);
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('library.file');

/**
 * Documento de retroalimentación del docente (EvaluationAttachment), no
 * evidencia del estudiante. Misma forma que la ruta de arriba (UUID, disco
 * 'local', sandbox CSP) pero la autorización es EvaluationAttachmentPolicy::
 * view() -- estudiante dueño, sus acudientes, el docente que evaluó y
 * observations.view.all --, NO SubmissionPolicy::view(), que dejaría pasar a
 * cualquier staff con acceso al proyecto. Siempre descarga (documentos).
 */
Route::get('/evaluaciones/adjuntos/{attachment:uuid}', function (EvaluationAttachment $attachment) {
    Gate::authorize('view', $attachment);

    return Storage::disk($attachment->file_disk)
        ->download($attachment->file_path, SafeDownloadName::for($attachment->original_filename));
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('evaluations.attachments.show');

/**
 * Boletín en PDF (ReportCard): UUID en la URL, disco 'local', descarga
 * siempre (Content-Disposition: attachment) y CSP sandbox. La autorización
 * es ReportCardPolicy::view() contra el ESTUDIANTE del boletín (acudiente
 * del estudiante o staff con report_cards.view; nunca el propio estudiante).
 */
Route::get('/boletines/{reportCard:uuid}', function (ReportCard $reportCard) {
    Gate::authorize('view', [ReportCard::class, $reportCard->student]);

    $filename = SafeDownloadName::for("boletin-{$reportCard->type}-{$reportCard->academic_year}.pdf", 'boletin.pdf');

    return Storage::disk($reportCard->file_disk)->download($reportCard->file_path, $filename);
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('report-cards.show');

/**
 * Foto de perfil de estudiante -- mismo criterio de disco privado que las
 * tres rutas de arriba. Autorización vía UserPolicy::viewPhoto(): personal o
 * alguno de los acudientes del propio estudiante, nunca por adivinar la URL
 * (uuid del estudiante, regla absoluta #5).
 */
Route::get('/estudiantes/{student:uuid}/foto', function (User $student) {
    Gate::authorize('viewPhoto', $student);

    abort_unless($student->hasPhoto(), 404);

    return Storage::disk($student->photo_disk)->response($student->photo_path);
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('students.photo.show');

/**
 * Mi perfil (todos los roles). La foto propia va en disco privado, como la de
 * estudiantes, con su propia Policy.
 */
Route::get('/perfil', MyProfile::class)->middleware(['auth', 'expire-delivered-session'])->name('profile.show');

Route::get('/perfil/foto/{user:uuid}', function (User $user) {
    Gate::authorize('viewProfilePhoto', $user);

    abort_unless($user->hasPhoto(), 404);

    return Storage::disk($user->photo_disk)->response($user->photo_path);
})->middleware(['auth', 'expire-delivered-session', SandboxPrivateFileResponse::class])->name('profile.photo');

/**
 * Portal de estudiante (Hito 3b-1). role:student, no parent — el padre se
 * queda en el placeholder de PortalHome hasta que se diseñe su propio
 * dashboard (fuera de alcance de este hito). Los modelos se resuelven por
 * la columna 'uuid' (regla absoluta #5: nunca IDs autoincrementales en URLs
 * de estudiantes), no por la 'id' interna.
 *
 * expire-delivered-session (Hito 3b-2): no-op para un login normal de
 * estudiante/padre -- solo actúa si session('active_grant_id') existe.
 */
Route::middleware(['auth', 'expire-delivered-session', 'role:student'])->group(function () {
    Route::get('/mis-proyectos', MyProjects::class)->name('student.projects.index');
    Route::get('/mis-proyectos/{project:uuid}', ProjectShow::class)->name('student.projects.show');
    /**
     * Dirección vieja de un foro de proyecto: hay avisos y correos que
     * enlazan a ella. withoutScopedBindings() porque Project no tiene una
     * relación 'threads'; que el hilo sea del proyecto se comprueba a mano.
     */
    Route::get('/mis-proyectos/{project:uuid}/foro/{thread:uuid}', function (Project $project, ForumThread $thread) {
        abort_unless($thread->project_id === $project->id, 404);
        Gate::authorize('view', $thread);

        return redirect()->route('portal.forums.show', $thread);
    })->name('student.forum.show')->withoutScopedBindings();
    /**
     * withoutScopedBindings() (Hito 3b-3), mismo motivo que la ruta de foro:
     * ExpectedEvidence no cuelga de Project por una relación de nombre
     * adivinable ('evidences()' no existe), y ni siquiera cuelga
     * directamente -- va por Phase. Se resuelve 'evidence' por su propio
     * uuid; ProjectShow::mount() verifica a mano que
     * $evidence->phase->project->id === $project->id (404 si no coincide).
     */
    Route::get('/mis-proyectos/{project:uuid}/evidencias/{evidence:uuid}', ProjectShow::class)
        ->name('student.evidence.show')
        ->withoutScopedBindings();
    // El chat de grupo vive ahora en /chat; el nombre se conserva.
    Route::get('/mi-grupo/chat', function () {
        $group = auth()->user()->group;

        return $group === null ? redirect()->route('portal.chat') : redirect()->route('portal.chat.show', ['ciclo', $group->uuid]);
    })->name('student.chat');
});

/** Calendario escolar de los cuatro roles; el del estudiante incluye sus tareas. */
Route::get('/calendario', CalendarPage::class)
    ->middleware(['auth', 'expire-delivered-session', 'role:student|parent|teacher|rector|coordinator'])
    ->name('portal.calendar');

/**
 * Drill-down del acudiente (campo de pensamiento → proyectos → detalle de
 * proyecto/evidencia), en modo estrictamente de solo lectura. role:parent,
 * no student -- simétrico al bloque de arriba.
 *
 * {child:uuid} resuelto por su propio uuid (regla absoluta #5, igual que
 * {project:uuid}/{evidence:uuid} en el bloque de estudiante) -- nunca por
 * el id autoincremental. isGuardianOf($child) se re-verifica en el
 * mount() de CADA componente, no solo acá ni solo en la Policy más
 * profunda -- mismo criterio de defensa en profundidad que
 * EvidenceShow::mount() ya aplica con la pertenencia evidencia↔proyecto:
 * un acudiente de OTRA familia con el uuid correcto de un hijo ajeno no
 * debe pasar ningún nivel, no solo el primero.
 *
 * withoutScopedBindings() en las tres rutas con más de un parámetro de
 * modelo ({child}+{field}, {child}+{project}, {child}+{project}+{evidence}):
 * User no tiene una relación projects()/thinkingFields() adivinable por
 * convención de nombre desde la que Laravel pudiera intentar el scoping
 * automático -- cada mount() resuelve y verifica la relación real a mano,
 * mismo motivo que ya exige withoutScopedBindings() en las rutas de
 * estudiante de arriba.
 */
Route::middleware(['auth', 'expire-delivered-session', 'role:parent'])->group(function () {
    Route::get('/hijos/proyectos', ChildProjects::class)->name('parent.projects.index');
    Route::get('/hijos/perfil', ChildProfile::class)->name('parent.profile');

    Route::get('/hijos/{child:uuid}/campos', ChildThinkingFields::class)
        ->name('parent.child.fields');

    Route::get('/hijos/{child:uuid}/campos/{field:slug}/proyectos', ChildFieldProjects::class)
        ->name('parent.child.field.projects')
        ->withoutScopedBindings();

    Route::get('/hijos/{child:uuid}/proyectos/{project:uuid}', ChildProjectShow::class)
        ->name('parent.child.project.show')
        ->withoutScopedBindings();

    Route::get('/hijos/{child:uuid}/proyectos/{project:uuid}/evidencias/{evidence:uuid}', ChildEvidenceShow::class)
        ->name('parent.child.evidence.show')
        ->withoutScopedBindings();
});
