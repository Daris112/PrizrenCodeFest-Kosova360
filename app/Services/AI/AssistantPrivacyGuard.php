<?php

namespace App\Services\AI;

class AssistantPrivacyGuard
{
    public function isPoliceOrEmergencyContent(string $message): bool
    {
        $message = str_replace('_', ' ', $message);

        return (bool) preg_match('/\b(police|polic(?:y|ia|ija|ije|iju|iji|inë|isë)|crime|criminal|theft|stolen|robbery|assault|attack|violence|violent|harassment|stalking|followed me|kidnap|murder|rape|abuse|domestic violence|fight|hit and run|vehicle collision|car accident|traffic accident|burglary|breaking in|fraud|scam|suspicious activity|threat|weapon|gun|firearm|drug dealer|emergency|medical emergency|injur(?:y|ed)|missing person|incident report|police report|policija|kriminal|kra[đd]a|ukraden|plja[čc]ka|nasilj\w*|uznemir\w*|proval\w*|saobra[ćc]ajn\w*|udes|ubistv\w*|pretnj\w*|oružj\w*|hitn\w*|krim\w*|vjedh\w*|dhun\w*|ngacm\w*|sulm\w*|grabitj\w*|aksident\w*|kërcënim\w*|arm[ëe]\w*|urgjenc\w*|lëndim\w*|povređ\w*|nestal\w*)\b/iu', $message);
    }

    public function containsPersonalContactOrPlate(string $message): bool
    {
        $message = str_replace('_', ' ', $message);

        return preg_match('/\b[A-Z0-9]{2,3}[- ]\d{3}[- ](?:[A-Z]{2}|\d{2})\b/iu', $message) === 1
            || preg_match('/[\w.+-]+@[\w.-]+\.[A-Z]{2,}/iu', $message) === 1
            || preg_match('/(?:\+?\d[\d\s().-]{7,}\d)/u', $message) === 1
            || preg_match('/\b(my name is|full name|first and last name|my address|home address|street address|address is|i live at|i live on|my exact location|my location is|passport number|passport no\.?|identity number|id number|social security number|date of birth|national id|personal id|emri im|emri dhe mbiemri|adresa ime|adresa e shtëpisë|banoj në|vendndodhja ime|numri i pasaportës|numri personal|data e lindjes|ime i prezime|kućna adresa|ulična adresa|živim na|moja lokacija|broj pasoša|broj lične karte|lični broj|lična karta|jmbg|broj telefona|adresa stanovanja|datum rođenja)\b/iu', $message) === 1;
    }
}
