<?php

namespace App\Mail;

use App\Models\Article;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ArticleCreated extends Mailable
{
    use SerializesModels;

    public function __construct(public Article $article)
    {
    }

    public function build(): self
    {
        return $this->subject('Новая статья — '.$this->article->name)
            ->view('emails.article-created');
    }
}
