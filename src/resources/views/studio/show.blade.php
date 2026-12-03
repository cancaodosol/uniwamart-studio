@extends('studio.layout')

@section('title', $resource->kind->label().' #'.$resource->id)

@section('content')
    <section class="panel">
        <div class="row">
            <h1>{{ $resource->kind->label() }} #{{ $resource->id }}</h1>
            @if ($resource->kind->urlLabel() !== null)
                <a class="button" href="{{ route('studio.resources.edit', $resource) }}">編集する</a>
            @endif
        </div>
        @if ($resource->kind->urlLabel() !== null)
            <dl>
                <dt>{{ $resource->kind->urlLabel() }}</dt>
                <dd>
                    @if ($resource->url === null)
                        未登録
                    @else
                        <a href="{{ $resource->url }}">{{ $resource->url }}</a>
                    @endif
                </dd>
                @if ($resource->kind->hasSummary())
                    <dt>概要文</dt>
                    <dd class="summary">{{ $resource->summary ?? '未登録' }}</dd>
                @endif
            </dl>
        @endif
    </section>

    @isset($materials)
        <section class="panel">
            <h2>紐付け済みの素材</h2>
            @if ($materials->isEmpty())
                <p>表示する素材がありません。</p>
            @else
                <ul class="records" id="linked-materials">
                    @foreach ($materials as $material)
                        <li><a href="{{ route('studio.resources.show', $material) }}">{{ $material->kind->label() }} #{{ $material->id }}</a></li>
                    @endforeach
                </ul>
            @endif
            @include('studio.pagination', ['pages' => $materials, 'label' => '紐付け済みの素材'])
        </section>

        <section class="panel">
            <h2>素材を追加</h2>
            @error('material_id')
                <p class="error" id="material-error" role="alert">{{ $message }}</p>
            @enderror

            @if ($availableMaterials->isEmpty())
                <p>表示する候補がありません。</p>
            @else
                <form method="post" action="{{ route('studio.resources.materials.store', $resource) }}">
                    @csrf
                    <label for="material_id">登録済みの素材</label>
                    <select id="material_id" name="material_id" required
                        @error('material_id') aria-invalid="true" aria-describedby="material-error" @enderror>
                        <option value="">素材を選択</option>
                        @foreach ($availableMaterials as $material)
                            <option value="{{ $material->id }}" @selected(old('material_id') == $material->id)>{{ $material->kind->label() }} #{{ $material->id }}</option>
                        @endforeach
                    </select>
                    <button class="button" type="submit">紐付ける</button>
                </form>
            @endif
            @include('studio.pagination', ['pages' => $availableMaterials, 'label' => '素材の候補'])
        </section>
    @endisset
@endsection
