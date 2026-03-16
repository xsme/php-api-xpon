<?php

namespace xsme\XponApi;

class XponApi
{
    /**
     * @var string $location adres API
     */
    private $location;

    /**
     * @var string $username nazwa użytkownika do autoryzacji
     */
    private $username;

    /**
     * @var string $password hasło do autoryzacji
     */
    private $password;

    /**
     * Konstruktor klasy XponApi
     * 
     * @param string $location  adres API
     * @param string $username  nazwa użytkownika do autoryzacji
     * @param string $password  hasło do autoryzacji
     * @return void
     */
    public function __construct(string $location, string $username, string $password)
    {
        $this->location = $location;
        $this->username = $username;
        $this->password = $password;
    }

    /**
     * Wykonanie zapytania do API
     * 
     * @param string $method    metoda HTTP (GET, POST, PUT, DELETE)
     * @param string $endpoint  endpoint API
     * @param array|null $data  dane do wysłania w przypadku metod POST, PUT, DELETE
     * @return array            zwraca tablicę z kodem HTTP i odpowiedzią z API
     */
    private function makeRequest(string $method, string $endpoint, array $data = null)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->location . $endpoint);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, "$this->username:$this->password");
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json'
        ]);

        if (strtoupper($method) === "POST") {
            curl_setopt($ch, CURLOPT_POST, true);
        }

        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            (in_array(strtoupper($method), ["POST", "PUT", "PATCH", "DELETE"]))
                ? json_encode($data)
                : null
        );

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'http_code' => $httpCode,
            'body' => json_decode($response, true)
        ];
    }

    /**
     * Dodanie parametrow do endPoint, najczesciej są to filtry dla zapytania
     * 
     * @param string $endPoint  podstawowy adres zapytania
     * @param array  $params    tablica z parametrami
     * @return string           zwraca gotowy link zapytania
     */
    private static function makeEndpoint(string $endPoint, array $params = [])
    {
        $query = http_build_query($params);
        $endPoint .= ($query) ? "/?" . $query : null;
        return $endPoint;
    }

    /**
     * Pobranie listy OLT-ów
     * 
     * @return array zwraca tablicę z informacjami o OLT-ach
     */
    public function getOlts()
    {
        return $this->makeRequest("GET", "/olts");
    }

    /**
     * Pobranie listy ONT-ów na podstawie podanych parametrów
     * 
     * @param array $params tablica z parametrami do filtrowania ONT-ów
     * @return array        zwraca tablicę z informacjami o ONT-ach 
     */
    public function getOnts($params = [])
    {
        $endPoint = static::makeEndpoint("/onts", $params);

        return $this->makeRequest("GET", $endPoint);
    }

    /**
     * Pobranie listy ONT-ów wykrytych w trybie autofind
     * 
     * @param array $params tablica z parametrami do filtrowania ONT-ów
     * @return array        zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsAutofind($params = [])
    {
        $endPoint = static::makeEndpoint("/onts/autofind", $params);

        return $this->makeRequest("GET", $endPoint);
    }

    /**
     * Pobranie listy ONT-ów wykrytych w trybie autofind dla podanych ID OLT-ów
     * 
     * @param array $olts   tablica z ID OLT-ów
     * @param array $params tablica z parametrami do filtrowania ONT-ów
     * @return array        zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsAutofindByOltIds($olts = [], $params = [])
    {
        $selectedOlts = implode(",", $olts);
        $endPoint = static::makeEndpoint("/onts/autofind/$selectedOlts", $params);

        return $this->makeRequest("GET", $endPoint);
    }

    /**
     * Pobranie listy ONT-ów na podstawie numeru seryjnego
     * 
     * @param string $serialNumber numer seryjny ONT-a
     * @return array               zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsBySerialNumber(string $serialNumber)
    {
        return $this->getOnts([
            "sn" => $serialNumber
        ]);
    }

    /**
     * Pobranie listy ONT-ów na podstawie ID klienta
     * 
     * @param int $customerId identyfikator klienta z systemu LMS
     * @return array          zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsByCustomerId(int $customerId)
    {
        return $this->getOnts([
            "customerid" => $customerId
        ]);
    }

    /**
     * Pobranie listy ONT-ów na podstawie ID węzła
     * 
     * @param int $nodeId identyfikator komputera z systemu LMS
     * @return array      zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsByNodeId(int $nodeId)
    {
        return $this->getOnts([
            "nodeid" => $nodeId
        ]);
    }

    /**
     * Pobranie listy ONT-ów na podstawie opisu ONT-a w XPON
     * 
     * @param string $description opis ONT-a
     * @return array              zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsByDescription(string $description)
    {
        return $this->getOnts([
            "description" => $description
        ]);
    }

    /**
     * Pobranie listy ONT-ów na podstawie nazwy OLT-a w XPON
     * 
     * @param string $oltName nazwa OLT-a, do którego podłączony jest ONT
     * @return array         zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsByOltName(string $oltName)
    {
        return $this->getOnts([
            "oltname" => $oltName
        ]);
    }

    /**
     * Pobranie listy ONT-ów na podstawie opisu OLT-a w XPON
     * 
     * @param string $oltDescription opis OLT-a, do którego podłączony jest ONT
     * @return array                 zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsByOltDescription(string $oltDescription)
    {
        return $this->getOnts([
            "oltdescription" => $oltDescription
        ]);
    }

    /**
     * Pobranie listy ONT-ów na podstawie ID OLT-a
     * 
     * @param int $oltId ID OLT-a, do którego podłączony jest ONT
     * @return array      zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsByOltId(int $oltId)
    {
        return $this->getOnts([
            "oltid" => $oltId
        ]);
    }

    /**
     * Pobranie listy ONT-ów na podstawie profilu usługowego
     * 
     * @param string $serviceProfile nazwa profilu usługowego przypisanego do ONT-a
     * @return array                 zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsByServiceProfile(string $serviceProfile)
    {
        return $this->getOnts([
            "serviceprofile" => $serviceProfile
        ]);
    }

    /**
     * Pobranie listy ONT-ów na podstawie profilu linii
     * 
     * @param string $lineProfile nazwa profilu linii przypisanego do ONT-a
     * @return array             zwraca tablicę z informacjami o ONT-ach
     */
    public function getOntsByLineProfile(string $lineProfile)
    {
        return $this->getOnts([
            "lineprofile" => $lineProfile
        ]);
    }

    /**
     * Pobranie informacji o ONT-c na podstawie selektora ONT-a, który jest 
     * unikalnym identyfikatorem ONT-a w XPON i składa się z ID OLT-a, sn ONT-a
     * 
     * @param string $ontSelector selektor ONT-a w formacie "oltId:serialNumber"
     * @return array              zwraca tablicę z informacjami o ONT
     */
    public function getOnt(string $ontSelector)
    {
        return $this->makeRequest("GET", "/onts/$ontSelector");
    }

    public function getOntServicePorts(string $ontSelector)
    {
        return $this->makeRequest("GET", "/onts/$ontSelector/serviceports");
    }

    public function postOntServicePortUpdate(string $ontSelector, int $servicePortId, array $params = [])
    {
        return $this->makeRequest("PATCH", "/onts/$ontSelector/serviceports/$servicePortId", $params);
    }

    /**
     * Dodanie ONT-a na podstawie podanych parametrów
      * 
      * @param array $params tablica z parametrami do dodania ONT-a
      * @return array        zwraca tablicę z informacjami o wyniku operacji dodania ONT-a
     */
    public function postOntCreate($params = [])
    {
        $allowedAttributes = [
            "oltid"         => "int",
            "sn"            => "string",
            "snmpifaceidx"  => "int",
            "frame"         => "int",
            "slot"          => "int",
            "port"          => "int",
            "ontid"         => "int",
            "description"   => "string",
            "serviceprofile" => "string",
            "lineprofile"   => "string",
            "configmode"    => "int",
            "customerid"    => "int",
            "nodeid"        => "int",
            "services"      => "array",
            "iptvports"     => "array",
            "setupprofile"  => "string",
            "active"        => "int",
        ];

        $filteredParams = array_intersect_key($params, $allowedAttributes);
        
        return $this->makeRequest("POST", "/onts", $filteredParams);
    }

    /**
     * Usunięcie ONT-a na podstawie selektora ONT-a, który jest unikalnym 
     * identyfikatorem ONT-a w XPON i składa się z ID OLT-a, sn ONT-a
     * 
     * @param string $ontSelector  selektor ONT-a w formacie "oltId:serialNumber"
     * @param bool $deleteRelated  opcjonalny parametr, który określa, czy mają zostać usunięte powiązane dane związane z ONT-em
     * @param bool $deleteCustomer opcjonalny parametr, który określa, czy mają zostać usunięte dane klienta powiązane z ONT-em
     * @return array               zwraca tablicę z informacjami o wyniku operacji usunięcia ONT-a
     */
    public function postOntDelete(string $ontSelector, bool $deleteRelated = false, bool $deleteCustomer = false)
    {
        $params = [
            "related"  => $deleteRelated,
            "customer" => $deleteCustomer
        ];

        return $this->makeRequest("DELETE", "/onts/$ontSelector", $params);
    }

    /**
     * Aktualizacja informacji o ONT-c na podstawie selektora ONT-a, który jest
     * unikalnym identyfikatorem ONT-a w XPON i składa się z ID OLT-a, sn ONT-a
     * 
     * @param string $ontSelector selektor ONT-a w formacie "oltId:serialNumber"
     * @param array $params       tablica z parametrami do aktualizacji informacji o ONT-c
     * @return array              zwraca tablicę z informacjami o wyniku operacji aktualizacji ONT-a
     */
    public function postOntUpdate(string $ontSelector, $params = [])
    {
        $allowedAttributes = [
            "oltid"         => "int",
            "sn"            => "string",
            "snmpifaceidx"  => "int",
            "frame"         => "int",
            "slot"          => "int",
            "port"          => "int",
            "ontid"         => "int",
            "description"   => "string",
            "serviceprofile" => "string",
            "lineprofile"   => "string",
            "configmode"    => "int",
            "customerid"    => "int",
            "nodeid"        => "int",
            "setupprofile"  => "string",
            "active"        => "int",
            "attributes"    => "array",
        ];

        $filteredParams = array_intersect_key($params, $allowedAttributes);

        return $this->makeRequest("PATCH", "/onts/$ontSelector", $filteredParams);
    }

    public function postOntSetup(string $ontSelector, $params = [])
    {
        return $this->makeRequest("POST", "/onts/$ontSelector/setup", $params);
    }

    /**
     * Reboot ONT-a na podstawie selektora ONT-a, który jest unikalnym identyfikatorem ONT-a w XPON i składa się z ID OLT-a, sn ONT-a
     * 
     * @param string $ontSelector selektor ONT-a w formacie "oltId:serialNumber"
     * @return array              zwraca tablicę z informacjami o wyniku operacji rebootowania ONT-a
     */
    public function postOntReboot(string $ontSelector)
    {
        return $this->makeRequest("POST", "/onts/$ontSelector/reboot");
    }

    /**
     * Przywrócenie ustawień fabrycznych ONT-a na podstawie selektora ONT-a, który jest unikalnym identyfikatorem ONT-a w XPON i składa się z ID OLT-a, sn ONT-a
     * 
     * @param string $ontSelector selektor ONT-a w formacie "oltId:serialNumber"
     * @return array              zwraca tablicę z informacjami o wyniku operacji przywracania ustawień fabrycznych ONT-a
     */
    public function postOntRestore(string $ontSelector)
    {
        return $this->makeRequest("POST", "/onts/$ontSelector/restoredefaults");
    }
}
