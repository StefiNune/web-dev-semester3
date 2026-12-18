<div class="form-field">
    <label for="author">Имя автора</label>
    <input id="author" name="author" type="text" value="{{ old('author', $comment->author) }}" maxlength="255" required
           @error('author') aria-invalid="true" aria-describedby="author-error" @enderror>
    @error('author') <span id="author-error" class="field-error" role="alert">{{ $message }}</span> @enderror
</div>

<div class="form-field">
    <label for="body">Комментарий</label>
    <textarea id="body" name="body" maxlength="2000" rows="6" required
              @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body', $comment->body) }}</textarea>
    @error('body') <span id="body-error" class="field-error" role="alert">{{ $message }}</span> @enderror
</div>
