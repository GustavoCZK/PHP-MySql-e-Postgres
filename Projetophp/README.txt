Explicação para: Por que PDO e Repository não são um ORM?


PDO (PHP Data Objects) é apenas uma camada de abstração de acesso a banco de dados. Ele padroniza a conexão e a execução de instruções SQL entre diferentes SGBDs, mas ainda exige que o desenvolvedor escreva todas as consultas SQL manualmente e receba arrays ou objetos genéricos.

Repository é um padrão de arquitetura (Design Pattern) que isola a lógica de persistência das regras de negócio, encapsulando consultas SQL dentro de métodos semânticos (como buscarPorId ou cadastrar).

Um ORM (Object-Relational Mapping), como Doctrine ou Eloquent, vai muito além: ele mapeia automaticamente tabelas em classes e atributos, gerencia relacionamentos (1:N, N:N), gera consultas SQL dinamicamente sem necessidade de escrevê-las manualmente, controla o ciclo de vida e mudanças de estado dos objetos em memória (Unit of Work) e automatiza migrações de esquema.