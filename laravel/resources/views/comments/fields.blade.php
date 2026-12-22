<p>Автор — {{ $comment->exists ? $comment->author : auth()->user()->name }}</p>

<div class="form-field">
    <label for="body">Комментарий</label>
    <textarea id="body" name="body" maxlength="2000" rows="6" required
              @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body', $comment->body) }}</textarea>
    @error('body') <span id="body-error" class="field-error" role="alert">{{ $message }}</span> @enderror
</div>
