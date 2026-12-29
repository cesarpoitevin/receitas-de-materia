# Dá para copiar um objeto átomo por átomo?

**Resumo do projeto Receitas de matéria, dezembro de 2026**

Copiar um objeto qualquer átomo por átomo está fora do alcance da técnica que testamos, a tomografia por sonda atômica. Mas dá para escrever uma **receita estatística** do material, com grau de confiança, e testar se uma cópia a cumpre. No computador, uma cópia feita só com a receita passou em todos os critérios definidos.

O projeto não fabricou nenhum material. Ele combina simulações, medições publicadas por outros grupos e um conjunto de dados reais de alumínio.

## A ideia

Desmontar um objeto em partículas, mapear cada uma e guardar o mapa como receita. Com a receita e as partículas certas, uma máquina refaria o objeto, como uma impressora 3D de matéria.

A técnica que mais se aproxima da primeira etapa é a sonda atômica (APT): ela arranca os átomos de uma ponta minúscula um a um, identifica cada um e reconstrói a amostra em 3D. A etapa de montagem está no começo. Em 2026, a CBN Nano Technologies relatou ter montado duas cadeias de carbono com oito átomos no total [1].

A escala também pesa. Um grama de carbono tem cerca de 5 × 10²² átomos. Montar um milhão deles por segundo levaria 1,6 bilhão de anos.

## O que limita a cópia exata

Simulamos um cristal com a rede do alumínio e duas espécies de átomos misturadas ao acaso. Na escala usada, 0% equivale a adivinhar a espécie de cada posição e 100% a acertar todas.

| Cenário | Átomos detectados | Erro lateral | Receita recuperada |
|---|---|---|---|
| Ponto de partida | 52% | 250 pm | 19% |
| Só detecção melhor | 99,9% | 250 pm | 26% |
| Só posição melhor | 52% | 50 pm | 52% |
| As duas | 99,9% | 50 pm | 99,9% |

O erro de posição pesa mais que a perda de átomos. A cópia exata pede erro lateral abaixo de uns 75 pm e detecção quase total.

![Receita recuperada conforme o erro lateral](imagens/receita_atomica.png)

Testamos também duas formas de corrigir o erro:

- **Conhecer a forma da ponta.** É a proposta do Project Tomo, que coloca a sonda dentro de um microscópio eletrônico [2]. No modelo, medir a forma com erro de 100 pm reduz o erro lateral de 356 para 59 pm. Isso só resolve se o erro aleatório de cada átomo for pequeno.
- **Usar um método bayesiano.** Ele recupera alguns pontos a mais quando os átomos saltam para posições vizinhas e indica onde confiar. Com um borrão de 250 pm em uma liga aleatória, não passa dos mesmos 26%: a informação se perdeu na medição.

![Efeito de conhecer a forma da ponta](imagens/correcao_da_ponta.png)

![Resultado do método bayesiano](imagens/reconstrucao_bayesiana.png)

Esse erro aleatório tem base física. O átomo pode rolar sobre o vizinho antes de sair, e isso talvez impeça a resolução atômica completa mesmo em metais puros [3, 4].

## O que os dados reais mostraram

Analisamos 2,1 milhões de íons de alumínio de um experimento público [5].

- **Em profundidade, os planos atômicos aparecem.** O erro é de 26% do espaçamento entre planos, ou 31 a 60 pm, conforme a família de planos, que não identificamos com segurança.
- **Na lateral, a rede não aparece.** O erro não pôde ser medido. O limite mínimo é de 57 pm no pior caso e passa de 127 pm para as famílias de planos mais prováveis. Os 250 pm da simulação são compatíveis com isso, mas não foram confirmados.
- **Só parte da amostra é nítida.** Os planos aparecem em 22 das 151 janelas analisadas, e a escala varia cerca de 20% ao longo da profundidade.

![Alumínio real: planos em profundidade e ausência da rede na lateral](imagens/aluminio_real.png)

## O que funciona: a receita estatística

A receita descreve o material em níveis: composição, rede cristalina, tendência entre vizinhos, defeitos, fabricação e critérios de aceitação. Todo número diz de onde veio, e o que foi medido ou estimado precisa ter incerteza.

**Teste com uma liga virtual de prata e ouro.** Medimos a amostra virtual com perdas e erros, escrevemos a receita e fabricamos uma cópia virtual a partir dela.

| | Prata | Densidade (g/cm³) | Tendência entre vizinhos | Resultado |
|---|---|---|---|---|
| Original | 50,2% | 14,86 | −0,162 | referência |
| Cópia pela receita | 49,8% | 14,90 | −0,158 | passou |
| Cópia só com a composição | 50,2% | 14,87 | 0,003 | reprovou |

Peso e densidade iguais não bastam para provar que a cópia é boa. A cópia aprovada é o mesmo material, não o mesmo objeto: metade das posições coincide, como se esperaria por acaso.

![Original, mapa da receita, cópia e teste](imagens/receita_AgAu_teste.png)

**Teste com um latão real.** Um artigo de 1997 mediu composição, rede e densidade do mesmo latão [6]. A partir da composição e da rede, calculamos 8,446 g/cm³. A densidade medida foi 8,43 ± 0,03, uma diferença de 0,2%.

## O sistema

O repositório traz um sistema em PHP que cadastra receitas, valida o formato, compara cópias e mostra o que cada medição sustenta. O resultado pode ser "passou", "reprovou" ou "inconclusivo", quando a incerteza é grande demais para decidir. As instruções estão no [README](../README.md).

![Tela da receita do alumínio](imagens/tela_qualidade.png)

## Limites

- Nada aqui passou por revisão científica, e nenhuma cópia física foi feita.
- As simulações supõem rede conhecida, duas espécies de átomos e pontas simétricas. Os valores mudam para outros materiais.
- O erro de partida de 250 pm é uma interpretação de um valor publicado para alumínio [3], não uma medição nossa.
- Os dados reais vêm de um único experimento, com a reconstrução pronta do autor. Aparelhos comerciais podem ser melhores.
- As tolerâncias dos testes foram escolhidas por nós.
- O formato é uma versão 0.2 própria, não um padrão reconhecido. Não fizemos busca de patentes.

## O que falta

1. Testar o formato com uma liga real medida por sonda atômica, para avaliar a tendência entre vizinhos.
2. Incluir os parâmetros de fabricação, hoje em branco.
3. Pedir a avaliação de alguém da área de materiais.

## Como repetir

O código das simulações e da análise está em [simulacoes.ipynb](simulacoes.ipynb). Os dados de alumínio não estão no repositório; baixe-os do Zenodo [5].

## Referências

1. CBN Nano Technologies. *Atomically precise mechanosynthesis of carbon structures on hydrogenated Si(100) by inverted-mode STM*. Preprint, 2026. [arXiv:2605.27250](https://arxiv.org/abs/2605.27250)
2. Kelly, Dunin-Borkowski e Meyer. *Project Tomo: Toward Atomic-scale Analytical Tomography*. Microscopy and Microanalysis 26, 2618-2621, 2020. [doi:10.1017/S1431927620022205](https://doi.org/10.1017/S1431927620022205)
3. Gault e outros. *Spatial Resolution(s) in Atom Probe Tomography*. Microscopy and Microanalysis 32, ozag064, 2026. [doi:10.1093/mam/ozag064](https://doi.org/10.1093/mam/ozag064) (lida na versão [arXiv:2601.04586](https://arxiv.org/abs/2601.04586))
4. Shaikh e outros. *Stochastic ion emission perturbation mechanisms in atom probe tomography: Linking simulations to experiment*. Physical Review Materials 10, 033802, 2026. [doi:10.1103/tg1g-s7r2](https://doi.org/10.1103/tg1g-s7r2) (lida na versão [arXiv:2509.13744](https://arxiv.org/abs/2509.13744))
5. Monajem. *Atom Probe Tomography Pure Aluminium Dataset*. Zenodo, 2023, CC BY 4.0. [doi:10.5281/zenodo.10131887](https://doi.org/10.5281/zenodo.10131887)
6. Voncken e Verkroost. *Powder diffraction of cubic α-brass*. Powder Diffraction 12, 228-229, 1997. [doi:10.1017/S0885715600009787](https://doi.org/10.1017/S0885715600009787) (lido só o resumo)

## Autoria

Ideia e direção: Cesar Poitevin. Simulações, análise, código e texto feitos com o Claude, da Anthropic.
