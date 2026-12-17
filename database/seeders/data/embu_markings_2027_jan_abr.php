<?php

/**
 * Marcação de Serviços — Regional Embu das Artes, janeiro a abril de 2027.
 *
 * Fonte: MARCACAO_DE_SERVICOS_REGIONAL_EA.pdf (intervalo de janeiro a abril
 * por causa da mudança para RRMs trimestrais).
 *
 * Cada linha liga-se ao evento do mesmo tipo, data e local; sem evento,
 * entra como evento avulso. "dia" é o dia da semana impresso no PDF e serve
 * de conferência da data. "libras" só existe nas tabelas com coluna TRAD.
 *
 * @return list<array{on: string, dia: string, time: string, type: string, location_key: string, place: string, anciao: string, libras?: bool}>
 */
return [
    // BATISMOS
    ['on' => '2027-01-03', 'dia' => 'dom', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'sls-central', 'place' => 'SLS - Central', 'anciao' => 'Israel Bastos Sarausa', 'libras' => true],
    ['on' => '2027-01-09', 'dia' => 'sáb', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'eg-central', 'place' => 'EG - Central', 'anciao' => 'Izaias Soares Mariano', 'libras' => true],
    ['on' => '2027-01-23', 'dia' => 'sáb', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'ea-central', 'place' => 'EA - Central', 'anciao' => 'Valdemiro Martins Pacheco', 'libras' => true],
    ['on' => '2027-02-13', 'dia' => 'sáb', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'its-marilu', 'place' => 'ITS - Jardim Marilu', 'anciao' => 'Elizeu Martins de Souza', 'libras' => true],
    ['on' => '2027-02-13', 'dia' => 'sáb', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'juq-central', 'place' => 'JUQ - Central', 'anciao' => 'Roberto Vaz de Camargo', 'libras' => true],
    ['on' => '2027-02-27', 'dia' => 'sáb', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'tbs-iasi', 'place' => 'TBS - Vila Iasi', 'anciao' => 'Sérgio Santim', 'libras' => true],
    ['on' => '2027-03-07', 'dia' => 'dom', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'sls-central', 'place' => 'SLS - Central', 'anciao' => 'Antônio de Pádua Lopes', 'libras' => true],
    ['on' => '2027-03-13', 'dia' => 'sáb', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'eg-central', 'place' => 'EG - Central', 'anciao' => 'Darci Rodrigues', 'libras' => true],
    ['on' => '2027-03-26', 'dia' => 'sex', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'eg-cipo', 'place' => 'EG - Cipó-Guaçu', 'anciao' => 'Albino Gomes Pedro', 'libras' => true],
    ['on' => '2027-03-27', 'dia' => 'sáb', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'ea-central', 'place' => 'EA - Central', 'anciao' => 'Oséias Rodrigues', 'libras' => true],
    ['on' => '2027-04-10', 'dia' => 'sáb', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'its-marilu', 'place' => 'ITS - Jardim Marilu', 'anciao' => 'Antônio José Rosa', 'libras' => true],
    ['on' => '2027-04-11', 'dia' => 'dom', 'time' => '18:00', 'type' => 'batismo', 'location_key' => 'juq-central', 'place' => 'JUQ - Central', 'anciao' => 'Sylvio José da Silva', 'libras' => true],
    ['on' => '2027-04-24', 'dia' => 'sáb', 'time' => '18:30', 'type' => 'batismo', 'location_key' => 'tbs-iasi', 'place' => 'TBS - Vila Iasi', 'anciao' => 'Marcelo Aparecido Pimenta', 'libras' => true],

    // REUNIÕES DA MOCIDADE
    ['on' => '2027-01-10', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'its-crispim', 'place' => 'ITS - Crispim', 'anciao' => 'Rodrigo Machado Soares', 'libras' => true],
    ['on' => '2027-01-10', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'ea-central', 'place' => 'EA - Central', 'anciao' => 'Ezequiel Alves Machado', 'libras' => true],
    ['on' => '2027-02-14', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'eg-cipo', 'place' => 'EG - Cipó-Guaçu', 'anciao' => 'Albino Gomes Pedro', 'libras' => true],
    ['on' => '2027-02-14', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'tbs-pirajussara', 'place' => 'TBS - Pirajussara', 'anciao' => 'Marcelo Aparecido Pimenta', 'libras' => true],
    ['on' => '2027-02-14', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'sls-central', 'place' => 'SLS - Central', 'anciao' => 'Roberto Carlos Pereira', 'libras' => true],
    ['on' => '2027-03-14', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'its-marilu', 'place' => 'ITS - Jd. Marilu', 'anciao' => 'Anderson de Jesus Gomes Rocha', 'libras' => true],
    ['on' => '2027-03-14', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'tbs-saint-moritz', 'place' => 'TBS - Jd. Saint Moritz', 'anciao' => 'Lucas Ferreira Gomes', 'libras' => true],
    ['on' => '2027-04-11', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'eg-central', 'place' => 'EG - Central', 'anciao' => 'Darci Rodrigues', 'libras' => true],
    ['on' => '2027-04-11', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'juq-central', 'place' => 'JUQ - Central', 'anciao' => 'Sylvio José da Silva', 'libras' => true],
    ['on' => '2027-04-11', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'tbs-iasi', 'place' => 'TBS - Vila Iasi', 'anciao' => 'Rodrigo Machado Soares', 'libras' => true],
    ['on' => '2027-04-11', 'dia' => 'dom', 'time' => '14:00', 'type' => 'reuniao-mocidade', 'location_key' => 'its-vila-santa-maria', 'place' => 'ITS - Vila Santa Maria', 'anciao' => 'Antônio José Rosa', 'libras' => true],

    // ENSAIOS REGIONAIS
    ['on' => '2027-01-17', 'dia' => 'dom', 'time' => '09:00', 'type' => 'ensaio-regional', 'location_key' => 'ea-central', 'place' => 'EA - Central', 'anciao' => 'Ezequiel Alves Machado'],
    ['on' => '2027-01-17', 'dia' => 'dom', 'time' => '09:00', 'type' => 'ensaio-regional', 'location_key' => 'tbs-maria-rosa', 'place' => 'TBS - Jd. Maria Rosa', 'anciao' => 'Lucas Ferreira Gomes'],
    ['on' => '2027-01-17', 'dia' => 'dom', 'time' => '09:00', 'type' => 'ensaio-regional', 'location_key' => 'juq-central', 'place' => 'JUQ - Central', 'anciao' => 'Rodrigo Machado Soares'],
    ['on' => '2027-03-21', 'dia' => 'dom', 'time' => '09:00', 'type' => 'ensaio-regional', 'location_key' => 'ea-jardim-da-luz', 'place' => 'EA - Jardim da Luz', 'anciao' => 'Elias Teixeira da Luz'],
    ['on' => '2027-03-21', 'dia' => 'dom', 'time' => '09:00', 'type' => 'ensaio-regional', 'location_key' => 'sls-central', 'place' => 'SLS - Central', 'anciao' => 'Oséias Rodrigues'],
    ['on' => '2027-03-21', 'dia' => 'dom', 'time' => '09:00', 'type' => 'ensaio-regional', 'location_key' => 'tbs-iasi', 'place' => 'TBS - Vila Iasi', 'anciao' => 'Marcelo Aparecido Pimenta'],
    ['on' => '2027-03-21', 'dia' => 'dom', 'time' => '14:00', 'type' => 'ensaio-regional', 'location_key' => 'eg-central', 'place' => 'EG - Central', 'anciao' => 'Darci Rodrigues'],
    ['on' => '2027-03-21', 'dia' => 'dom', 'time' => '14:00', 'type' => 'ensaio-regional', 'location_key' => 'its-marilu', 'place' => 'ITS - Jd. Marilu', 'anciao' => 'Antônio José Rosa'],

    // CULTO PARA JOVENS (ACIMA DE 12 ANOS)
    ['on' => '2027-01-02', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'tbs-maria-rosa', 'place' => 'TBS - Jd. Maria Rosa', 'anciao' => 'Darci Rodrigues'],
    ['on' => '2027-01-16', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'juq-justinos', 'place' => 'JUQ - Justinos', 'anciao' => 'Lucas Ferreira Gomes'],
    ['on' => '2027-02-06', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'tbs-maria-rosa', 'place' => 'TBS - Jd. Maria Rosa', 'anciao' => 'Marcelo Aparecido Pimenta'],
    ['on' => '2027-02-19', 'dia' => 'sex', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'eg-cipo', 'place' => 'EG - Cipó', 'anciao' => 'Albino Gomes Pedro'],
    ['on' => '2027-02-20', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'juq-barnabes', 'place' => 'JUQ - Barnabés', 'anciao' => 'Rodrigo Machado Soares'],
    ['on' => '2027-02-20', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'ea-santa-tereza', 'place' => 'EA - Jd. Santa Tereza', 'anciao' => 'Lucas Ferreira Gomes'],
    ['on' => '2027-03-06', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'tbs-maria-rosa', 'place' => 'TBS - Jd. Maria Rosa', 'anciao' => 'Aparecido Messias'],
    ['on' => '2027-03-20', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'juq-justinos', 'place' => 'JUQ - Justinos', 'anciao' => 'Marcelo Aparecido Pimenta'],
    ['on' => '2027-04-03', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'tbs-maria-rosa', 'place' => 'TBS - Jd. Maria Rosa', 'anciao' => 'Douglas Ailton André Gonçalves'],
    ['on' => '2027-04-16', 'dia' => 'sex', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'eg-central', 'place' => 'EG - Central', 'anciao' => 'Marcelo Aparecido Pimenta'],
    ['on' => '2027-04-17', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'juq-barnabes', 'place' => 'JUQ - Barnabés', 'anciao' => 'Ezequiel Alves Machado'],
    ['on' => '2027-04-17', 'dia' => 'sáb', 'time' => '19:30', 'type' => 'culto-jovens-12', 'location_key' => 'ea-angela', 'place' => 'EA - Jd. Ângela', 'anciao' => 'Nilo Manfredini Filho'],
];
