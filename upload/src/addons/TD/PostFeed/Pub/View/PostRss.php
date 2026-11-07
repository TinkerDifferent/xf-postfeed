<?php

namespace TD\PostFeed\Pub\View;

use Laminas\Feed\Writer\Feed;
use XF\Mvc\View;
use XF\Pub\View\FeedHelper;

class PostRss extends View
{
	public function renderRss()
	{
		if (isset($this->params['rss']))
		{
			return $this->params['rss'];
		}

		$app = \XF::app();
		$router = $app->router('public');

		/** @var \XF\Entity\Forum|null $forum */
		$forum = $this->params['forum'];

		$feed = new Feed();
		FeedHelper::setupFeed(
			$feed,
			$app->options()->boardTitle . ': ' . ($forum ? $forum->title : \XF::phrase('new_posts')),
			'',
			$router->buildLink('canonical:whats-new/posts/index.rss', null, $forum ? ['forum' => $forum->node_id] : []),
			$forum ? $router->buildLink('canonical:forums', $forum) : $router->buildLink('canonical:whats-new/posts')
		);

		/** @var \XF\Entity\Post $post */
		foreach ($this->params['posts'] AS $post)
		{
			$thread = $post->Thread;
			$entry = $feed->createEntry();

			$author = [
				'name' => $post->User ? $post->User->username : $post->username,
				'email' => 'invalid@example.com',
			];
			if ($post->User)
			{
				$author['uri'] = $router->buildLink('canonical:members', $post->User);
			}

			$entry
				->setId(FeedHelper::buildGuid('post', $post->post_id))
				->setTitle($post->isFirstPost() ? $thread->title : 'Re: ' . $thread->title)
				->setLink($router->buildLink('canonical:posts', $post))
				->setCommentLink($router->buildLink('canonical:threads', $thread))
				->setDateCreated($post->post_date)
				->setDateModified($post->last_edit_date ?: $post->post_date)
				->addAuthor($author);

			if ($thread->Forum)
			{
				$entry->addCategory([
					'term' => $thread->Forum->title,
					'scheme' => $router->buildLink('canonical:forums', $thread->Forum),
				]);
			}

			// The whole post, not a snippet.
			$content = trim($app->bbCode()->render(
				$post->message,
				'html',
				'post:rss',
				$post,
				['noProxy' => true, 'lightbox' => false, 'noCookieConsent' => true]
			));
			if ($content !== '')
			{
				$entry->setContent($content);
			}

			$feed->addEntry($entry);
		}

		$rss = $feed->orderByDate()->export('rss', true);

		if ($this->params['cache'])
		{
			$this->params['cache']->save($this->params['cacheKey'], $rss, 300);
		}

		return $rss;
	}
}
