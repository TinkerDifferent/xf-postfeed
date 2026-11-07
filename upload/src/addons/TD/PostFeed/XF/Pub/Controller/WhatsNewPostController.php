<?php

namespace TD\PostFeed\XF\Pub\Controller;

use XF\Mvc\ParameterBag;

/**
 * whats-new/posts/index.rss: one item per post, newest first. XenForo's own
 * feeds have one item per thread and only ever show its first post.
 * ?forum=<node id> limits it to one forum.
 */
class WhatsNewPostController extends XFCP_WhatsNewPostController
{
	public function actionIndex(ParameterBag $params)
	{
		if ($this->responseType != 'rss')
		{
			return parent::actionIndex($params);
		}

		$this->assertNotEmbeddedImageRequest();

		$visitor = \XF::visitor();

		$forum = null;
		$forumId = $this->filter('forum', 'uint');
		if ($forumId)
		{
			/** @var \XF\Entity\Forum $forum */
			$forum = $this->em()->find('XF:Forum', $forumId, ['Node']);
			if (!$forum || !$forum->canView())
			{
				return $this->notFound();
			}
		}

		// Feed readers poll; most polls in a five minute window get the same
		// answer. Keyed by permission set, since that decides what is visible.
		$cache = $this->app->cache();
		$cacheKey = 'tdPostFeed_' . $forumId . '_' . $visitor->permission_combination_id;
		$rss = $cache ? $cache->fetch($cacheKey) : false;
		if ($rss !== false)
		{
			return $this->view('TD\PostFeed:PostRss', '', ['rss' => $rss]);
		}

		$limit = 50;

		$finder = $this->finder('XF:Post')
			->where('message_state', 'visible')
			->where('Thread.discussion_state', 'visible')
			->where('Thread.discussion_type', '!=', 'redirect')
			->with([
				'User',
				'Thread.Forum',
				'Thread.Forum.Node.Permissions|' . $visitor->permission_combination_id,
			])
			->order('post_date', 'DESC')
			->limit($limit * 3);

		if ($forum)
		{
			$finder->where('Thread.node_id', $forum->node_id);
		}
		else
		{
			$finder->where('Thread.Forum.find_new', 1);
		}

		// Over-fetch, then drop what this visitor (a guest, for a feed reader)
		// may not see, the same way XenForo's forum feed does.
		$posts = $finder->fetch()->filterViewable()->slice(0, $limit);

		return $this->view('TD\PostFeed:PostRss', '', [
			'forum' => $forum,
			'posts' => $posts,
			'cache' => $cache,
			'cacheKey' => $cacheKey,
		]);
	}
}
