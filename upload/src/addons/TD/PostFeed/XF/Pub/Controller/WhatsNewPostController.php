<?php

namespace TD\PostFeed\XF\Pub\Controller;

use XF\Mvc\ParameterBag;

/**
 * whats-new/posts/index.rss: one item per post, newest first. XenForo's own
 * feeds have one item per thread and only ever show its first post.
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

		$limit = 50;
		$visitor = \XF::visitor();

		// Over-fetch, then drop what this visitor (a guest, for a feed reader)
		// may not see, the same way XenForo's forum feed does.
		$posts = $this->finder('XF:Post')
			->where('message_state', 'visible')
			->where('Thread.discussion_state', 'visible')
			->where('Thread.discussion_type', '!=', 'redirect')
			->where('Thread.Forum.find_new', 1)
			->with([
				'User',
				'Thread.Forum',
				'Thread.Forum.Node.Permissions|' . $visitor->permission_combination_id,
			])
			->order('post_date', 'DESC')
			->limit($limit * 3)
			->fetch()
			->filterViewable()
			->slice(0, $limit);

		return $this->view('TD\PostFeed:PostRss', '', ['posts' => $posts]);
	}
}
