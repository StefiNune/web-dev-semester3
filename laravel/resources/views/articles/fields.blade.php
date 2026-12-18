<div class="form-field">
    <label for="name">Название</label>
    <input id="name" name="name" type="text" value="{{ old('name', $article->name) }}" maxlength="255" required
           @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
    @error('name') <span id="name-error" class="field-error" role="alert">{{ $message }}</span> @enderror
</div>

<div class="form-field">
    <label for="date">Дата публикации</label>
    <input id="date" name="date" type="date" value="{{ old('date', $article->date?->format('Y-m-d')) }}" required
           @error('date') aria-invalid="true" aria-describedby="date-error" @enderror>
    @error('date') <span id="date-error" class="field-error" role="alert">{{ $message }}</span> @enderror
</div>

<fieldset class="image-field">
    <legend>Изображение</legend>
    <div class="image-options">
        @foreach ($images as $preview => $full)
            <label class="image-option">
                <input type="radio" name="preview_image" value="{{ $preview }}"
                       @checked(old('preview_image', $article->preview_image) === $preview) required>
                <img src="{{ asset($preview) }}" alt="Изображение {{ $loop->iteration }}">
                <span>Изображение {{ $loop->iteration }}</span>
            </label>
        @endforeach
    </div>
    @error('preview_image') <span class="field-error" role="alert">{{ $message }}</span> @enderror
</fieldset>

<div class="form-field">
    <label for="short_desc">Краткое описание</label>
    <textarea id="short_desc" name="short_desc" maxlength="255" rows="3"
              @error('short_desc') aria-invalid="true" aria-describedby="short-desc-error" @enderror>{{ old('short_desc', $article->short_desc) }}</textarea>
    <span class="field-hint">До 255 символов, необязательное поле.</span>
    @error('short_desc') <span id="short-desc-error" class="field-error" role="alert">{{ $message }}</span> @enderror
</div>

<div class="form-field">
    <label for="description">Текст статьи</label>
    <textarea id="description" name="description" maxlength="10000" rows="8" required
              @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $article->description) }}</textarea>
    @error('description') <span id="description-error" class="field-error" role="alert">{{ $message }}</span> @enderror
</div>
