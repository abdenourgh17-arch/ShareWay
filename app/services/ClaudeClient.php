<?php
// Petit client pour l'API Messages de Claude (Anthropic), avec cURL.
// La clé API reste côté serveur (config.php) : le navigateur ne la voit jamais.

class ClaudeClient
{
    private const URL = 'https://api.anthropic.com/v1/messages';
    private const VERSION_API = '2023-06-01';

    private string $cle;
    private string $modele;

    public function __construct(string $cle, string $modele)
    {
        $this->cle = $cle;
        $this->modele = $modele;
    }

    // Demande une réponse en texte libre
    public function texte(string $system, array $messages, int $maxTokens = 600): string
    {
        $reponse = $this->envoyer([
            'model'      => $this->modele,
            'max_tokens' => $maxTokens,
            'system'     => $system,
            'messages'   => $messages,
        ]);

        $texte = '';
        foreach ($reponse['content'] ?? [] as $bloc) {
            if (($bloc['type'] ?? '') === 'text') {
                $texte .= $bloc['text'];
            }
        }
        return trim($texte);
    }

    // Demande une réponse STRUCTURÉE : on force Claude à "appeler un outil"
    // dont on fournit le schéma JSON, et on récupère les arguments qu'il a remplis.
    public function structure(string $system, string $message, string $nomOutil, string $descriptionOutil, array $schema, int $maxTokens = 500): array
    {
        $reponse = $this->envoyer([
            'model'       => $this->modele,
            'max_tokens'  => $maxTokens,
            'system'      => $system,
            'messages'    => [['role' => 'user', 'content' => $message]],
            'tools'       => [[
                'name'         => $nomOutil,
                'description'  => $descriptionOutil,
                'input_schema' => $schema,
            ]],
            'tool_choice' => ['type' => 'tool', 'name' => $nomOutil],
        ]);

        foreach ($reponse['content'] ?? [] as $bloc) {
            if (($bloc['type'] ?? '') === 'tool_use' && ($bloc['name'] ?? '') === $nomOutil) {
                return (array) $bloc['input'];
            }
        }
        throw new RuntimeException("Réponse de l'IA inattendue (pas de résultat structuré).");
    }

    // Envoie la requête HTTP et renvoie la réponse décodée
    private function envoyer(array $corps): array
    {
        $curl = curl_init(self::URL);
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 40,
            CURLOPT_HTTPHEADER     => [
                'content-type: application/json',
                'x-api-key: ' . $this->cle,
                'anthropic-version: ' . self::VERSION_API,
            ],
            CURLOPT_POSTFIELDS     => json_encode($corps, JSON_UNESCAPED_UNICODE),
        ]);

        $brut = curl_exec($curl);
        $codeHttp = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $erreurCurl = curl_error($curl);
        curl_close($curl);

        if ($brut === false) {
            throw new RuntimeException("Impossible de joindre l'API Claude : $erreurCurl");
        }

        $donnees = json_decode($brut, true);
        if ($codeHttp !== 200 || !is_array($donnees)) {
            $detail = $donnees['error']['message'] ?? substr((string) $brut, 0, 200);
            throw new RuntimeException("API Claude (HTTP $codeHttp) : $detail");
        }
        return $donnees;
    }
}
