<?php

namespace OCA\User_SAML;

use OCP\ICacheFactory;
use OCP\ICache;
use OCP\IConfig;
use Psr\Log\LoggerInterface;

class LocalUsers
{
	/** @var ICache */
	private $cache;
	/** @var LoggerInterface */
	private $logger;
	/** @var IConfig */
	private $config;

	public function __construct(
		ICacheFactory $cacheFactory,
		LoggerInterface $logger,
		IConfig $config,
	) {
		$this->cache = $cacheFactory->createDistributed('user_saml');
		$this->logger = $logger;
		$this->config = $config;
	}

	public function getUsers($reload = false)
	{
		if (!$reload) {
			$cacheValue = $this->cache->get('LocalUsers');

			if ($cacheValue !== null) {
				return json_decode(base64_decode($cacheValue), true);
			}
		}

		$value = [];
		$fileContent = '';
		$path = $this->config->getAppValue('user_saml', 'general-localUserFilePath', '');
		if ($path === '') {
			return [];
		}

		try {
			$fileContent = @file_get_contents($path);
		} catch (\Throwable $e) {
			$this->logger->error('SAML LocalUsers - {e}', ['e' => $e]);
			return [];
		}
		if ($fileContent === false) {
			$this->logger->error('SAML LocalUsers - cannot read {path}', ['path' => $path]);
			return [];
		}

		$items = json_decode($fileContent, true);
		if (!is_array($items)) {
			$this->logger->error('SAML LocalUsers - invalid JSON in {path}: {msg}', ['path' => $path, 'msg' => json_last_error_msg()]);
			return [];
		}

		foreach ($items as $item) {
			if (isset($item['U_ID']) && isset($item['MAIL']) && isset($item['NAME'])) {
				$value[] = [
					'ID' => (string)$item['U_ID'],
					'MAIL' => (string)$item['MAIL'],
					'NAME' => (string)$item['NAME'],
					'COMMON_MAIL' => (string)$item['MAIL'],
				];
			}
		}

		$this->cache->set('LocalUsers', base64_encode(json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE)), 3600);

		return $value;
	}

	public function getUser($uid)
	{
		foreach ($this->getUsers() as $user) {
			if ($user['ID'] === $uid) {
				return $user;
			}
		}

		return null;
	}
}
