<?php

namespace App\Providers;

use App\Modules\Communication\Listeners\NotifyDirectMessageRecipient;
use App\Modules\Community\Events\DirectMessageSent;
use App\Modules\Community\Models\StaffPost;
use App\Modules\Community\Models\StaffPostReply;
use App\Modules\Community\Policies\StaffPostPolicy;
use Illuminate\Database\Eloquent\Relations\Relation;

use App\Modules\Communication\Listeners\NotifyStudentsOfNewProject;
use App\Modules\Project\Events\ProjectPublished;
use App\Models\User;
use App\Modules\Assessment\Events\SubmissionEvaluated;
use App\Modules\Assessment\Events\SubmissionRegistered;
use App\Modules\Assessment\Events\SubmissionWithdrawn;
use App\Modules\Assessment\Models\Evaluation;
use App\Modules\Assessment\Models\EvaluationAttachment;
use App\Modules\Assessment\Events\AgendaNoteSent;
use App\Modules\Communication\Listeners\NotifyAgendaNoteRecipients;
use App\Modules\Assessment\Models\Observation;
use App\Modules\Assessment\Models\ReportCard;
use App\Modules\Assessment\Models\Rubric;
use App\Modules\Assessment\Models\Submission;
use App\Modules\Assessment\Policies\EvaluationAttachmentPolicy;
use App\Modules\Assessment\Policies\EvaluationPolicy;
use App\Modules\Assessment\Policies\ObservationPolicy;
use App\Modules\Assessment\Policies\ReportCardPolicy;
use App\Modules\Assessment\Policies\RubricPolicy;
use App\Modules\Assessment\Policies\SubmissionPolicy;
use App\Modules\Community\Events\ChatMessageSent;
use App\Modules\Community\Events\ForumPostCreated;
use App\Modules\Community\Events\ForumPostLiked;
use App\Modules\Community\Events\ForumPostUnliked;
use App\Modules\Community\Events\PrivateChatMessageSent;
use App\Modules\Community\Events\SchoolEventCreated;
use App\Modules\Community\Events\SchoolEventDeleted;
use App\Modules\Community\Events\SchoolEventRescheduled;
use App\Modules\Community\Events\StaffPostPublished;
use App\Modules\Community\Events\StaffPostReplyCreated;
use App\Modules\Communication\Listeners\NotifyStaffReplyAuthor;
use App\Modules\Communication\Listeners\NotifyTeachersOfStaffPost;
use App\Modules\Communication\Listeners\NotifySchoolEventCancelled;
use App\Modules\Communication\Listeners\NotifySchoolEventParticipants;
use App\Modules\Communication\Listeners\NotifySchoolEventRescheduled;
use App\Modules\Community\Models\ChatMessage;
use App\Modules\Community\Models\PrivateChatMessage;
use App\Modules\Community\Models\DirectConversation;
use App\Modules\Community\Models\DirectMessage;
use App\Modules\Community\Policies\DirectConversationPolicy;
use App\Modules\Community\Models\ForumPost;
use App\Modules\Community\Models\ForumThread;
use App\Modules\Community\Models\GalleryPost;
use App\Modules\Community\Models\PrivateChatThread;
use App\Modules\Community\Models\SchoolEvent;
use App\Modules\Library\Models\LibraryItem;
use App\Modules\Library\Policies\LibraryItemPolicy;
use App\Modules\Library\Events\LibraryItemReviewed;
use App\Modules\Communication\Listeners\NotifyLibraryItemReviewed;
use App\Modules\Community\Policies\SchoolEventPolicy;
use App\Modules\Community\Policies\ChatMessagePolicy;
use App\Modules\Community\Policies\ForumPostPolicy;
use App\Modules\Community\Policies\ForumThreadPolicy;
use App\Modules\Community\Policies\GalleryPostPolicy;
use App\Modules\Community\Policies\PrivateChatThreadPolicy;
use App\Modules\Communication\Listeners\NotifyForumReplyAuthor;
use App\Modules\Communication\Listeners\NotifyPrivateChatParticipants;
use App\Modules\Communication\Listeners\NotifyStudentOfEvaluation;
use App\Modules\Communication\Listeners\NotifyTeacherOfForumActivity;
use App\Modules\Communication\Listeners\NotifyTeacherOfNewSubmission;
use App\Modules\Institution\Models\Cycle;
use App\Modules\Institution\Models\Group;
use App\Modules\Institution\Models\SchoolGrade;
use App\Modules\Institution\Models\ThinkingField;
use App\Modules\Institution\Policies\CyclePolicy;
use App\Modules\Institution\Policies\GroupPolicy;
use App\Modules\Institution\Policies\SchoolGradePolicy;
use App\Modules\Institution\Policies\ThinkingFieldPolicy;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Observers\ProjectObserver;
use App\Modules\Project\Policies\ProjectPolicy;
use App\Modules\Tracking\Listeners\RecordChatMessageSent;
use App\Modules\Tracking\Listeners\RecordForumPostCreated;
use App\Modules\Tracking\Listeners\RecordForumPostLiked;
use App\Modules\Tracking\Listeners\RecordForumPostUnliked;
use App\Modules\Tracking\Listeners\RecordSubmissionEvaluated;
use App\Modules\Tracking\Listeners\RecordSubmissionRegistered;
use App\Modules\Tracking\Listeners\RecordSubmissionWithdrawn;
use App\Http\Middleware\ExpireDeliveredStudentSession;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Solo alias: enforceMorphMap() afectaría a permisos y notificaciones.
        Relation::morphMap([
            'forum_thread' => ForumThread::class,
            'forum_post' => ForumPost::class,
            'staff_post' => StaffPost::class,
            'staff_post_reply' => StaffPostReply::class,
            'direct_message' => DirectMessage::class,
            'observation' => Observation::class,
            'chat_message' => ChatMessage::class,
            'private_chat_message' => PrivateChatMessage::class,
            'direct_conversation' => DirectConversation::class,
            'private_chat_thread' => PrivateChatThread::class,
            'chat_group' => Group::class,
            'chat_grade' => SchoolGrade::class,
        ]);

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Cycle::class, CyclePolicy::class);
        Gate::policy(ThinkingField::class, ThinkingFieldPolicy::class);
        Gate::policy(SchoolGrade::class, SchoolGradePolicy::class);
        Gate::policy(Group::class, GroupPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Rubric::class, RubricPolicy::class);
        Gate::policy(Evaluation::class, EvaluationPolicy::class);
        Gate::policy(EvaluationAttachment::class, EvaluationAttachmentPolicy::class);
        Gate::policy(ReportCard::class, ReportCardPolicy::class);
        Gate::policy(Observation::class, ObservationPolicy::class);
        Gate::policy(Submission::class, SubmissionPolicy::class);
        Gate::policy(ForumThread::class, ForumThreadPolicy::class);
        Gate::policy(ForumPost::class, ForumPostPolicy::class);
        Gate::policy(StaffPost::class, StaffPostPolicy::class);
        Gate::policy(ChatMessage::class, ChatMessagePolicy::class);
        Gate::policy(DirectConversation::class, DirectConversationPolicy::class);
        Gate::policy(GalleryPost::class, GalleryPostPolicy::class);
        Gate::policy(PrivateChatThread::class, PrivateChatThreadPolicy::class);
        Gate::policy(SchoolEvent::class, SchoolEventPolicy::class);
        Gate::policy(LibraryItem::class, LibraryItemPolicy::class);
        Gate::before(fn ($user, $ability) => $user->hasRole('super_admin') ? true : null);

        Project::observe(ProjectObserver::class);

        // Sesión entregada (Hito 3b-2): sin esto, ExpireDeliveredStudentSession
        // solo corre en el GET inicial de cada página Livewire -- los POST
        // /livewire/update posteriores (submit(), enviar mensaje de chat, etc.)
        // lo saltaban, así que una sesión expirada seguía pudiendo escribir
        // mientras la pestaña siguiera abierta. Livewire solo reaplica los
        // middleware que la ruta original ya tenía, así que no afecta a
        // /admin ni /academia.
        Livewire::addPersistentMiddleware([ExpireDeliveredStudentSession::class]);

        // Tracking (Hito 4): registro explícito, igual que Policies/Observer
        // arriba -- este proyecto no usa auto-discovery de Listeners (viven
        // bajo app/Modules/, no en app/Listeners).
        Event::listen(ProjectPublished::class, NotifyStudentsOfNewProject::class);
        Event::listen(AgendaNoteSent::class, NotifyAgendaNoteRecipients::class);
        Event::listen(SubmissionEvaluated::class, RecordSubmissionEvaluated::class);
        Event::listen(SubmissionRegistered::class, RecordSubmissionRegistered::class);
        Event::listen(SubmissionWithdrawn::class, RecordSubmissionWithdrawn::class);
        Event::listen(ForumPostCreated::class, RecordForumPostCreated::class);
        Event::listen(ChatMessageSent::class, RecordChatMessageSent::class);
        Event::listen(ForumPostLiked::class, RecordForumPostLiked::class);
        Event::listen(ForumPostUnliked::class, RecordForumPostUnliked::class);

        // Communication (Hito 5a/5b): mismo patrón, registro explícito.
        // Dos listeners distintos sobre el mismo ForumPostCreated a
        // propósito -- cubren destinatarios y canales distintos (autor del
        // post padre vs. docente con autoridad de proyecto), no se
        // fusionan en uno solo.
        Event::listen(ForumPostCreated::class, NotifyForumReplyAuthor::class);
        Event::listen(ForumPostCreated::class, NotifyTeacherOfForumActivity::class);
        Event::listen(SubmissionRegistered::class, NotifyTeacherOfNewSubmission::class);
        Event::listen(SubmissionEvaluated::class, NotifyStudentOfEvaluation::class);
        Event::listen(PrivateChatMessageSent::class, NotifyPrivateChatParticipants::class);
        Event::listen(DirectMessageSent::class, NotifyDirectMessageRecipient::class);
        Event::listen(SchoolEventCreated::class, NotifySchoolEventParticipants::class);
        Event::listen(SchoolEventRescheduled::class, NotifySchoolEventRescheduled::class);
        Event::listen(SchoolEventDeleted::class, NotifySchoolEventCancelled::class);
        Event::listen(StaffPostPublished::class, NotifyTeachersOfStaffPost::class);
        Event::listen(StaffPostReplyCreated::class, NotifyStaffReplyAuthor::class);
        Event::listen(LibraryItemReviewed::class, NotifyLibraryItemReviewed::class);
    }
}
