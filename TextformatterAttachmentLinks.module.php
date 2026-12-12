<?php namespace ProcessWire;

class TextformatterAttachmentLinks extends Textformatter {
	/** @return array{title: string, summary: string, version: int, requires: string} */
	public static function getModuleInfo(): array {
		return [
			'title' => 'Attachment Links',
			'summary' => 'Adds icons, types, and sizes to local attachment links only, remote links are unchanged.',
			'version' => 1,
			'requires' => 'PHP>=8.4',
		];
	}

	/** @param mixed $value */
	public function formatValue(Page $page, Field $field, &$value): void {
		if(!is_string($value) || stripos($value, '<a') === false) return;
		$html = \Dom\HTMLDocument::createFromString('<!doctype html><html><body>' . $value . '</body></html>', LIBXML_NOERROR, 'UTF-8');
		$body = $html->body;
		if(!$body) return;
		$changed = false;

		foreach($body->getElementsByTagName('a') as $link) {
			$parent = $link->parentNode;
			$text = $link->textContent ?? '';
			if(!$parent || $link->classList->contains('attachment-link') || trim($text) === '') continue;
			$file = $this->findAttachment($page, $link->getAttribute('href') ?? '');
			if(!$file) continue;

			$extension = strtolower($file->ext);
			$size = $file->filesizeStr;
			if($extension === '' || $size === '') continue;
			$icon = match($extension) {
				'pdf' => 'file-pdf-o',
				'doc', 'docx', 'odt' => 'file-word-o',
				'xls', 'xlsx', 'ods', 'csv' => 'file-excel-o',
				'ppt', 'pptx', 'odp' => 'file-powerpoint-o',
				'zip', 'rar', '7z', 'gz', 'tar' => 'file-archive-o',
				'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp' => 'file-image-o',
				default => 'file-o',
			};
			$symbol = $html->createElement('em');
			$symbol->setAttribute('class', 'fa fa-' . $icon);
			$symbol->setAttribute('aria-hidden', 'true');
			$parent->insertBefore($symbol, $link);
			$link->classList->add('attachment-link');
			$type = strtoupper($extension);
			if(!preg_match('/\(\s*' . preg_quote($type, '/') . '\s*,[^()]+\)\s*$/i', $text)) {
				$link->append($html->createTextNode(" ($type, $size)"));
			}
			$changed = true;
		}

		if(!$changed) return;
		$value = '';
		foreach($body->childNodes as $child) $value .= $html->saveHtml($child);
	}

	protected function findAttachment(Page $page, string $href): ?Pagefile {
		$url = parse_url(trim($href));
		if($url === false || !isset($url['path']) || isset($url['user']) || isset($url['pass'])) return null;
		$config = $this->wire()->config;
		if(isset($url['host'])) {
			$site = parse_url($config->urls->httpRoot);
			if($site === false || !isset($site['host'], $site['scheme'])) return null;
			$scheme = strtolower($url['scheme'] ?? $site['scheme']);
			if($scheme !== strtolower($site['scheme']) || strcasecmp($url['host'], $site['host']) !== 0) return null;
			$defaultPort = $scheme === 'https' ? 443 : 80;
			if(($url['port'] ?? $defaultPort) !== ($site['port'] ?? $defaultPort)) return null;
		} elseif(isset($url['scheme'])) {
			return null;
		}

		$path = rawurldecode($url['path']);
		if(!str_starts_with($path, $config->urls->files) || str_contains($path, '\\') || str_contains($path, "\0")) return null;
		if(preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $path)) return null;
		$file = $page->filesManager()?->getFile($path);
		if(!$file || rawurldecode($file->url) !== $path) return null;
		$owner = $file->pagefiles->getPage();
		$fileField = $file->pagefiles->getField();
		return $owner && $fileField && $owner->viewable() && $owner->viewable($fileField->name) ? $file : null;
	}
}
