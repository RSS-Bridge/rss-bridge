<?php

abstract class BridgeAbstract
{
    const NAME = null;

    const URI = null;

    const DONATION_URI = '';

    const DESCRIPTION = 'No description provided';

    /**
     * Preferably a github username
     */
    const MAINTAINER = 'No maintainer';

    /**
     * Cache TTL in seconds
     */
    const CACHE_TIMEOUT = 3600;

    const CONFIGURATION = [];

    const PARAMETERS = [];

    const TEST_DETECT_PARAMETERS = [];

    /**
     * This is a convenient const for the limit option in bridge contexts.
     * Can be inlined and modified if necessary.
     */
    protected const LIMIT = [
        'name'          => 'Limit',
        'type'          => 'number',
        'title'         => 'Maximum number of items to return',
    ];

    protected array $items = [];

    protected array $inputs = [];

    protected ?string $queriedContext = '';

    private array $configuration = [];

    public function __construct(
        protected CacheInterface $cache,
        protected Logger $logger
    ) {
    }

    abstract public function collectData(): void;

    /**
     * @return array<string, mixed>
     */
    public function getFeed(): array
    {
        return [
            'name'          => $this->getName(),
            'uri'           => $this->getURI(),
            'donationUri'   => $this->getDonationURI(),
            'icon'          => $this->getIcon(),
        ];
    }

    public function getName(): string
    {
        return static::NAME ?? $this->getShortName();
    }

    public function getURI(): string
    {
        return static::URI ?? 'https://github.com/RSS-Bridge/rss-bridge/';
    }

    public function getDonationURI(): string
    {
        return static::DONATION_URI;
    }

    public function getIcon(): string
    {
        if (static::URI) {
            // This favicon may or may not exist
            return rtrim(static::URI, '/') . '/favicon.ico';
        }
        return '';
    }

    public function getOption(string $name): mixed
    {
        return $this->configuration[$name] ?? null;
    }

    /**
     * The description is only used in bridge card rendering on frontpage
     */
    public function getDescription(): string
    {
        return static::DESCRIPTION;
    }

    public function getMaintainer(): string
    {
        return static::MAINTAINER;
    }

    public function getParameters(): array
    {
        return static::PARAMETERS;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getCacheTimeout(): int
    {
        return static::CACHE_TIMEOUT;
    }

    public function loadConfiguration(): void
    {
        foreach (static::CONFIGURATION as $optionName => $optionValue) {
            $section = $this->getShortName();
            $configurationOption = Configuration::getConfig($section, $optionName);

            if ($configurationOption !== null) {
                $this->configuration[$optionName] = $configurationOption;
                continue;
            }

            if (isset($optionValue['required']) && $optionValue['required'] === true) {
                throw new ClientException(sprintf('Missing configuration option: %s', $optionName));
            }
            if (isset($optionValue['defaultValue'])) {
                $this->configuration[$optionName] = $optionValue['defaultValue'];
            }
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    public function setInput(array $input): void
    {
        // This is the submitted context
        $contextName = $input['context'] ?? null;
        if ($contextName) {
            // Context hinting (optional)
            $this->queriedContext = $contextName;
            unset($input['context']);
        }

        $parameters = $this->getParameters();

        if ($parameters === []) {
            if ($input !== []) {
                throwClientException('Unexpected parameters');
            }
            return;
        }

        $validator = new ParameterValidator();

        // $input IS PASSED BY REFERENCE!
        $errors = $validator->validateInput($input, $parameters);
        if ($errors !== []) {
            $invalidParameterKeys = array_column($errors, 'name');
            throwClientException(sprintf('Invalid parameters value(s): %s', implode(', ', $invalidParameterKeys)));
        }

        // Guess the context from input data
        if (empty($this->queriedContext)) {
            $queriedContext = $validator->getQueriedContext($input, $parameters);
            if ($queriedContext === false) {
                throw new \Exception('Mixed context parameters');
            }
            $this->queriedContext = $queriedContext;
        }

        if ($this->queriedContext === null) {
            throwClientException('Required parameter(s) missing');
        }

        $this->setInputWithContext($input, $this->queriedContext);
    }

    /**
     * @param array<string, mixed> $input
     */
    private function setInputWithContext(array $input, ?string $queriedContext): void
    {
        $parameters = $this->getParameters();

        // Import and assign all inputs to their context
        foreach ($input as $name => $value) {
            foreach ($parameters as $context => $set) {
                if (array_key_exists($name, $parameters[$context])) {
                    $this->inputs[$context][$name]['value'] = $value;
                }
            }
        }

        // Apply default values to missing data
        $contextNames = [$queriedContext];
        if (array_key_exists('global', $parameters)) {
            $contextNames[] = 'global';
        }

        foreach ($contextNames as $context) {
            if (! isset($parameters[$context])) {
                // unknown context provided by client, throw exception here? or continue?
            }

            foreach ($parameters[$context] as $name => $parameter) {
                if (isset($this->inputs[$context][$name]['value'])) {
                    continue;
                }

                $type = $parameter['type'] ?? 'text';

                switch ($type) {
                    case 'checkbox':
                        $this->inputs[$context][$name]['value'] = $input[$context][$name]['value'] ?? false;
                        break;
                    case 'list':
                        if (! isset($parameter['defaultValue'])) {
                            $firstItem = reset($parameter['values']);
                            if (is_array($firstItem)) {
                                $firstItem = reset($firstItem);
                            }
                            $this->inputs[$context][$name]['value'] = $firstItem;
                        } else {
                            $this->inputs[$context][$name]['value'] = $parameter['defaultValue'];
                        }
                        break;
                    default:
                        if (isset($parameter['defaultValue'])) {
                            $this->inputs[$context][$name]['value'] = $parameter['defaultValue'];
                        }
                        break;
                }
            }
            unset($parameter);
        }

        // Copy global parameter values to the guessed context
        if (array_key_exists('global', $parameters)) {
            foreach ($parameters['global'] as $name => $parameter) {
                if (isset($input[$name])) {
                    $value = $input[$name];
                } else {
                    if (($parameter['type'] ?? null) === 'checkbox') {
                        $value = false;
                    } elseif (isset($parameter['defaultValue'])) {
                        $value = $parameter['defaultValue'];
                    } else {
                        continue;
                    }
                }
                $this->inputs[$queriedContext][$name]['value'] = $value;
            }
        }

        // Only keep guessed context parameters values
        if (isset($this->inputs[$queriedContext])) {
            $this->inputs = [
                $queriedContext => $this->inputs[$queriedContext],
            ];
        } else {
            $this->inputs = [];
        }
    }

    protected function getInput(string $input): mixed
    {
        return $this->inputs[$this->queriedContext][$input]['value'] ?? null;
    }

    /**
     * Get the key name of a given input
     * Can process multilevel arrays with two levels, the max level a list can have
     *
     * @param string $input The input name
     * @return int|string|null The accompaning key to a given input or null if the input is not defined
     */
    public function getKey(string $input): int|string|null
    {
        if (! isset($this->inputs[$this->queriedContext][$input]['value'])) {
            return null;
        }

        $contexts = $this->getParameters();

        if (array_key_exists('global', $contexts)) {
            if (array_key_exists($input, $contexts['global'])) {
                $contextName = 'global';
            }
        }
        $contextName ??= $this->queriedContext;

        $needle = $this->inputs[$this->queriedContext][$input]['value'];
        foreach ($contexts[$contextName][$input]['values'] as $first_level_key => $first_level_value) {
            if (! is_array($first_level_value) && $needle === (string) $first_level_value) {
                return $first_level_key;
            }
            if (is_array($first_level_value)) {
                foreach ($first_level_value as $second_level_key => $second_level_value) {
                    if ($needle === (string) $second_level_value) {
                        return $second_level_key;
                    }
                }
            }
        }
        return null;
    }

    public function detectParameters(string $url): ?array
    {
        $regex = '/^(https?:\/\/)?(www\.)?(.+?)(\/)?$/';

        $contexts = $this->getParameters();

        if (
            $contexts === []
            && preg_match($regex, $url, $urlMatches) > 0
            && preg_match($regex, static::URI, $bridgeUriMatches) > 0
            && $urlMatches[3] === $bridgeUriMatches[3]
        ) {
            return [];
        }
        return null;
    }

    protected function loadCacheValue(string $key, mixed $default = null): mixed
    {
        return $this->cache->get($this->getShortName() . '_' . $key, $default);
    }

    protected function saveCacheValue(string $key, mixed $value, int $ttl = 86400): void
    {
        $this->cache->set($this->getShortName() . '_' . $key, $value, $ttl);
    }

    public function getShortName(): string
    {
        return (new \ReflectionClass($this))->getShortName();
    }
}
