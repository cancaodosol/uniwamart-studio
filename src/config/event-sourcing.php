<?php

use App\Studio\Events\ArticleManuscriptUrlRecorded;
use App\Studio\Events\MaterialAttachedToArticle;
use App\Studio\Events\ProjectCommentDeleted;
use App\Studio\Events\ProjectCommentEdited;
use App\Studio\Events\ProjectCommentPosted;
use App\Studio\Events\ProjectCreated;
use App\Studio\Events\ProjectDetailsUpdated;
use App\Studio\Events\PublicationInfoRecorded;
use App\Studio\Events\RecordingWaitCleared;
use App\Studio\Events\RecordingWaitMarked;
use App\Studio\Events\ResourceCommentDeleted;
use App\Studio\Events\ResourceCommentEdited;
use App\Studio\Events\ResourceCommentPosted;
use App\Studio\Events\ResourceDetailsUpdated;
use App\Studio\Events\ResourceFileAttached;
use App\Studio\Events\ResourceProgressRecorded;
use App\Studio\Events\ResourceProjectChanged;
use App\Studio\Events\ResourceRegistered;
use App\Studio\Events\ResourceRenamed;
use App\Studio\Events\ResourceRetired;
use App\Studio\Events\StageAssigneesRecorded;
use Spatie\EventSourcing\EventSerializers\JsonEventSerializer;
use Spatie\EventSourcing\Snapshots\EloquentSnapshot;
use Spatie\EventSourcing\Snapshots\EloquentSnapshotRepository;
use Spatie\EventSourcing\StoredEvents\HandleStoredEventJob;
use Spatie\EventSourcing\StoredEvents\Models\EloquentStoredEvent;
use Spatie\EventSourcing\StoredEvents\Repositories\EloquentStoredEventRepository;
use Spatie\EventSourcing\Support\CarbonNormalizer;
use Spatie\EventSourcing\Support\ModelIdentifierNormalizer;
use Spatie\EventSourcing\Support\ObjectNormalizer;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;

return [

    /*
     * These directories will be scanned for projectors and reactors. They
     * will be registered to Projectionist automatically.
     */
    'auto_discover_projectors_and_reactors' => [
        app()->path(),
    ],

    /*
     * This directory will be used as the base path when scanning
     * for projectors and reactors.
     */
    'auto_discover_base_path' => base_path(),

    /*
     * Projectors are classes that build up projections. You can create them by performing
     * `php artisan event-sourcing:create-projector`. When not using auto-discovery,
     * Projectors can be registered in this array or a service provider.
     */
    'projectors' => [
        // App\Projectors\YourProjector::class
    ],

    /*
     * Reactors are classes that handle side-effects. You can create them by performing
     * `php artisan event-sourcing:create-reactor`. When not using auto-discovery
     * Reactors can be registered in this array or a service provider.
     */
    'reactors' => [
        // App\Reactors\YourReactor::class
    ],

    /*
     * A queue is used to guarantee that all events get passed to the projectors in
     * the right order. Here you can set of the name of the queue.
     */
    'queue' => env('EVENT_PROJECTOR_QUEUE_NAME', null),

    /*
     * When a Projector or Reactor throws an exception the event Projectionist can catch it
     * so all other projectors and reactors can still do their work. The exception will
     * be passed to the `handleException` method on that Projector or Reactor.
     */
    'catch_exceptions' => env('EVENT_PROJECTOR_CATCH_EXCEPTIONS', false),

    /*
     * This class is responsible for storing events in the EloquentStoredEventRepository.
     * To add extra behaviour you can change this to a class of your own. It should
     * extend the \Spatie\EventSourcing\StoredEvents\Models\EloquentStoredEvent model.
     */
    'stored_event_model' => EloquentStoredEvent::class,

    /*
     * This class is responsible for storing events. To add extra behaviour you
     * can change this to a class of your own. The only restriction is that
     * it should implement \Spatie\EventSourcing\StoredEvents\Repositories\EloquentStoredEventRepository.
     */
    'stored_event_repository' => EloquentStoredEventRepository::class,

    /*
     * This class is responsible for storing snapshots. To add extra behaviour you
     * can change this to a class of your own. The only restriction is that
     * it should implement \Spatie\EventSourcing\Snapshots\EloquentSnapshotRepository.
     */
    'snapshot_repository' => EloquentSnapshotRepository::class,

    /*
     * This class is responsible for storing events in the EloquentSnapshotRepository.
     * To add extra behaviour you can change this to a class of your own. It should
     * extend the \Spatie\EventSourcing\Snapshots\EloquentSnapshot model.
     */
    'snapshot_model' => EloquentSnapshot::class,

    /*
     * This class is responsible for handling stored events. To add extra behaviour you
     * can change this to a class of your own. The only restriction is that
     * it should implement \Spatie\EventSourcing\StoredEvents\HandleDomainEventJob.
     */
    'stored_event_job' => HandleStoredEventJob::class,

    /*
     * Similar to Relation::enforceMorphMap() this option will make sure that every event has a
     * corresponding alias defined. Otherwise, an exception is thrown
     * if you try to persist an event without alias.
     */
    'enforce_event_class_map' => true,

    /*
     * Similar to Relation::morphMap() you can define which alias responds to which
     * event class. This allows you to change the namespace or class names
     * of your events but still handle older events correctly.
     */
    'event_class_map' => [
        'studio_resource_registered' => ResourceRegistered::class,
        'studio_resource_details_updated' => ResourceDetailsUpdated::class,
        'studio_material_attached_to_article' => MaterialAttachedToArticle::class,
        'studio_resource_progress_recorded' => ResourceProgressRecorded::class,
        'studio_recording_wait_marked' => RecordingWaitMarked::class,
        'studio_recording_wait_cleared' => RecordingWaitCleared::class,
        'studio_publication_info_recorded' => PublicationInfoRecorded::class,
        'studio_stage_assignees_recorded' => StageAssigneesRecorded::class,
        'studio_resource_file_attached' => ResourceFileAttached::class,
        'studio_resource_renamed' => ResourceRenamed::class,
        'studio_article_manuscript_url_recorded' => ArticleManuscriptUrlRecorded::class,
        'studio_resource_retired' => ResourceRetired::class,
        'studio_resource_project_changed' => ResourceProjectChanged::class,
        'studio_project_created' => ProjectCreated::class,
        'studio_project_details_updated' => ProjectDetailsUpdated::class,
        'studio_project_comment_posted' => ProjectCommentPosted::class,
        'studio_project_comment_edited' => ProjectCommentEdited::class,
        'studio_project_comment_deleted' => ProjectCommentDeleted::class,
        'studio_resource_comment_posted' => ResourceCommentPosted::class,
        'studio_resource_comment_edited' => ResourceCommentEdited::class,
        'studio_resource_comment_deleted' => ResourceCommentDeleted::class,
    ],

    /*
     * This class is responsible for serializing events. By default an event will be serialized
     * and stored as json. You can customize the class name. A valid serializer
     * should implement Spatie\EventSourcing\EventSerializers\EventSerializer.
     */
    'event_serializer' => JsonEventSerializer::class,

    /*
     * These classes normalize and restore your events when they're serialized. They allow
     * you to efficiently store PHP objects like Carbon instances, Eloquent models, and
     * Collections. If you need to store other complex data, you can add your own normalizers
     * to the chain. See https://symfony.com/doc/current/components/serializer.html#normalizers
     */
    'event_normalizers' => [
        CarbonNormalizer::class,
        ModelIdentifierNormalizer::class,
        DateTimeNormalizer::class,
        ArrayDenormalizer::class,
        ObjectNormalizer::class,
    ],

    /*
     * In production, you likely don't want the package to auto-discover the event handlers
     * on every request. The package can cache all registered event handlers.
     * More info:
     * https://spatie.be/docs/laravel-event-sourcing/v7/advanced-usage/discovering-projectors-and-reactors#content-caching-discovered-projectors-and-reactors
     *
     * Here you can specify where the cache should be stored.
     */
    'cache_path' => base_path('bootstrap/cache'),

    /*
     * When storable events are fired from aggregates roots, the package can fire off these
     * events as regular events as well.
     */

    'dispatch_events_from_aggregate_roots' => false,

    /*
     * This setting determines which column is used to order events when retrieving
     * events for a specific aggregate.
     *
     * Options:
     * - 'id' (default): Orders by the auto-incrementing ID column. This is the traditional
     *   behavior but can cause MySQL "Out of sort memory" errors with large event payloads
     *   because it requires a filesort operation.
     *
     * - 'aggregate_version': Orders by the aggregate_version column. This is semantically
     *   correct for event sourcing and uses the existing (aggregate_uuid, aggregate_version)
     *   index, avoiding filesort operations and preventing memory issues with large payloads.
     *
     * Note: This only affects queries filtered by aggregate_uuid. Global event queries
     * (without uuid filter) always use 'id' for proper cross-aggregate ordering.
     */
    'aggregate_event_order_column' => 'id',
];
