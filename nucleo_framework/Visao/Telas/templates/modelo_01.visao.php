<!-- ==============================================================================
     ne4x-framework — Template Modelo 01: Corporativo SaaS / Tech / FinTech
     Origem: origem/template/Modelo-01.html
     ============================================================================== -->
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ne4x Contabilidade & Tech | Inteligência e Tecnologia</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Economica:ital,wght@0,400;0,700;1,400;1,700&family=Ubuntu+Sans+Mono:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ne4x: {
                            primary: '#1672B8',
                            primaryHover: '#115a93',
                            secondary: '#BCBCBC',
                            dark: '#070F2B',
                            darker: '#030716',
                            light: '#F8F9FA'
                        }
                    },
                    fontFamily: {
                        ubuntu: ['"Ubuntu Sans Mono"', 'monospace'],
                        economica: ['Economica', 'sans-serif'],
                    },
                    animation: {
                        'marquee': 'marquee 25s linear infinite',
                    },
                    keyframes: {
                        marquee: {
                            '0%': { transform: 'translateX(0%)' },
                            '100%': { transform: 'translateX(-100%)' },
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Economica', sans-serif;
            font-size: 1.25rem;
        }
        h1, h2, h3, h4, h5, h6, .font-tech {
            font-family: '"Ubuntu Sans Mono"', monospace;
        }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="bg-white text-gray-900 antialiased selection:bg-ne4x-primary selection:text-white">

    <!-- Barra de Controle do Desenvolvedor ne4x -->
    <aside class="bg-[#0b0f19] text-gray-300 px-4 py-2 text-xs flex justify-between items-center border-b border-gray-800 fixed top-0 w-full z-50">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="font-mono font-bold text-white">⚡ ne4x-framework</span>
            <span class="text-gray-500">|</span>
            <span>Template 01: Corporativo SaaS / Tech / FinTech</span>
        </div>
        <div class="flex items-center gap-4">
            <a href="/templates" class="text-sky-400 hover:text-sky-300 font-mono transition-colors">&larr; Voltar à Galeria de Templates</a>
            <a href="/" class="text-gray-400 hover:text-white font-mono transition-colors">Início</a>
            <a href="/painel" class="text-gray-400 hover:text-white font-mono transition-colors">Painel</a>
        </div>
    </aside>

    <!-- Navegação Fixa -->
    <nav class="fixed w-full z-40 top-8 bg-ne4x-dark/90 backdrop-blur-md border-b border-ne4x-primary/20 transition-all duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <a href="#" class="flex items-center gap-3 group">
                    <div class="flex items-end gap-1 h-8">
                        <div class="w-2.5 bg-ne4x-secondary h-4 group-hover:bg-ne4x-primary transition-colors"></div>
                        <div class="w-2.5 bg-ne4x-secondary h-6 group-hover:bg-ne4x-primary transition-colors delay-75"></div>
                        <div class="w-2.5 bg-white h-8 group-hover:bg-ne4x-primary transition-colors delay-150"></div>
                    </div>
                    <span class="font-ubuntu text-2xl font-bold text-white tracking-tight">Ne4x</span>
                </a>

                <div class="hidden md:flex items-center gap-8 font-ubuntu text-sm">
                    <a href="#diferenciais" class="text-gray-300 hover:text-ne4x-primary transition-colors">Diferenciais</a>
                    <a href="#servicos" class="text-gray-300 hover:text-ne4x-primary transition-colors">Serviços</a>
                    <a href="#jornada" class="text-gray-300 hover:text-ne4x-primary transition-colors">Como Funciona</a>
                    <a href="/blog" class="text-gray-300 hover:text-ne4x-primary transition-colors">Blog</a>
                </div>

                <div class="hidden md:flex items-center gap-3">
                    <a href="#contato" class="font-ubuntu text-sm font-bold bg-ne4x-primary hover:bg-ne4x-primaryHover text-white px-6 py-2.5 rounded-full shadow-[0_0_15px_rgba(22,114,184,0.4)] hover:shadow-[0_0_25px_rgba(22,114,184,0.6)] transition-all">
                        Falar no WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 1. Hero Section -->
    <section class="relative pt-40 pb-20 lg:pt-52 lg:pb-32 bg-ne4x-dark overflow-hidden">
        <div class="absolute top-0 right-0 w-1/2 h-full bg-ne4x-primary/5 skew-x-12 translate-x-20 blur-3xl rounded-full"></div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div>
                    <span class="font-tech text-ne4x-primary font-bold tracking-widest uppercase text-sm mb-4 block">
                        // O Futuro do seu negócio
                    </span>
                    <h1 class="font-ubuntu text-4xl lg:text-5xl xl:text-6xl text-white font-bold leading-tight mb-6">
                        Crescimento acelerado com uma <span class="text-transparent bg-clip-text bg-gradient-to-r from-ne4x-primary to-blue-300">contabilidade inteligente.</span>
                    </h1>
                    <p class="text-gray-300 text-xl lg:text-2xl mb-8 font-economica max-w-lg">
                        Tecnologia a favor da sua empresa. Deixe a burocracia com a Ne4x e foque no que realmente importa: o seu lucro.
                    </p>
                    <div class="flex flex-col sm:flex-row gap-4 font-ubuntu text-sm">
                        <a href="#contato" class="flex items-center justify-center gap-2 bg-ne4x-primary hover:bg-ne4x-primaryHover text-white px-8 py-4 rounded-xl font-bold shadow-[0_0_20px_rgba(22,114,184,0.3)] transition-all transform hover:-translate-y-1">
                            Quero Abrir Minha Empresa
                        </a>
                        <a href="#contato" class="flex items-center justify-center gap-2 border-2 border-ne4x-primary text-white hover:bg-ne4x-primary/10 px-8 py-4 rounded-xl font-bold transition-all transform hover:-translate-y-1">
                            Trocar de Contador
                        </a>
                    </div>
                </div>

                <div class="hidden lg:flex justify-end relative">
                    <div class="relative w-[400px] h-[400px]">
                        <div class="absolute inset-0 bg-gradient-to-tr from-ne4x-primary/20 to-transparent rounded-full animate-pulse blur-xl"></div>
                        <div class="absolute right-0 top-10 bg-[#0a1536] border border-ne4x-primary/30 rounded-2xl p-6 shadow-2xl backdrop-blur-sm w-80 transform hover:scale-105 transition-transform duration-500">
                            <div class="flex justify-between items-center mb-6">
                                <span class="font-tech text-xs text-gray-400">RECEITA_MENSAL</span>
                                <i class="ph ph-trend-up text-ne4x-primary text-xl"></i>
                            </div>
                            <div class="font-ubuntu text-3xl text-white font-bold mb-2">R$ 142.500</div>
                            <div class="flex items-end gap-2 h-24 mt-6">
                                <div class="w-full bg-ne4x-secondary/20 rounded-t-sm h-[40%]"></div>
                                <div class="w-full bg-ne4x-secondary/20 rounded-t-sm h-[60%]"></div>
                                <div class="w-full bg-ne4x-secondary/20 rounded-t-sm h-[30%]"></div>
                                <div class="w-full bg-ne4x-secondary/20 rounded-t-sm h-[80%]"></div>
                                <div class="w-full bg-ne4x-primary rounded-t-sm h-[100%] shadow-[0_0_15px_rgba(22,114,184,0.5)]"></div>
                            </div>
                        </div>
                        
                        <div class="absolute -left-10 bottom-20 bg-[#0a1536] border border-ne4x-secondary/30 rounded-2xl p-5 shadow-2xl backdrop-blur-sm w-64 transform hover:scale-105 transition-transform duration-500 delay-100">
                            <div class="flex items-center gap-4">
                                <div class="bg-green-500/20 p-3 rounded-full text-green-400">
                                    <i class="ph ph-check-circle text-2xl"></i>
                                </div>
                                <div>
                                    <div class="font-ubuntu text-sm text-white font-bold">Impostos em Dia</div>
                                    <div class="text-gray-400 text-sm">Sem multas</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Diferenciais -->
    <section id="diferenciais" class="py-24 bg-ne4x-light">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="font-tech text-ne4x-primary font-bold tracking-widest text-sm mb-2 block">
                    // POR QUE A NE4X?
                </span>
                <h2 class="font-ubuntu text-3xl lg:text-4xl text-ne4x-dark font-bold mb-4">
                    Muito mais que apurar impostos
                </h2>
                <p class="text-gray-600">
                    Esqueça a contabilidade tradicional e burocrática. Construímos um ecossistema focado em dar clareza financeira e suporte real para você.
                </p>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-2 transition-all duration-300 group">
                    <div class="w-14 h-14 bg-ne4x-primary/10 rounded-xl flex items-center justify-center mb-6 group-hover:bg-ne4x-primary transition-colors">
                        <i class="ph ph-chats-circle text-3xl text-ne4x-primary group-hover:text-white transition-colors"></i>
                    </div>
                    <h3 class="font-ubuntu font-bold text-xl text-gray-900 mb-3">100% Digital & Humana</h3>
                    <p class="text-gray-600 text-lg leading-snug">
                        Respostas rápidas por WhatsApp com especialistas de verdade. Nada de falar apenas com robôs chatos.
                    </p>
                </div>
                <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-2 transition-all duration-300 group">
                    <div class="w-14 h-14 bg-ne4x-primary/10 rounded-xl flex items-center justify-center mb-6 group-hover:bg-ne4x-primary transition-colors">
                        <i class="ph ph-piggy-bank text-3xl text-ne4x-primary group-hover:text-white transition-colors"></i>
                    </div>
                    <h3 class="font-ubuntu font-bold text-xl text-gray-900 mb-3">Economia Tributária</h3>
                    <p class="text-gray-600 text-lg leading-snug">
                        Planejamento estratégico contínuo para garantir que você pague apenas o imposto estritamente necessário e justo.
                    </p>
                </div>
                <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-2 transition-all duration-300 group">
                    <div class="w-14 h-14 bg-ne4x-primary/10 rounded-xl flex items-center justify-center mb-6 group-hover:bg-ne4x-primary transition-colors">
                        <i class="ph ph-device-mobile text-3xl text-ne4x-primary group-hover:text-white transition-colors"></i>
                    </div>
                    <h3 class="font-ubuntu font-bold text-xl text-gray-900 mb-3">Tecnologia de Ponta</h3>
                    <p class="text-gray-600 text-lg leading-snug">
                        Emissão de notas, relatórios e dados da sua empresa em tempo real, literalmente na palma da sua mão.
                    </p>
                </div>
                <div class="bg-white p-8 rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-2 transition-all duration-300 group">
                    <div class="w-14 h-14 bg-ne4x-primary/10 rounded-xl flex items-center justify-center mb-6 group-hover:bg-ne4x-primary transition-colors">
                        <i class="ph ph-chart-line-up text-3xl text-ne4x-primary group-hover:text-white transition-colors"></i>
                    </div>
                    <h3 class="font-ubuntu font-bold text-xl text-gray-900 mb-3">BPO Financeiro</h3>
                    <p class="text-gray-600 text-lg leading-snug">
                        Terceirize o financeiro (contas a pagar e receber) com a nossa equipe e foque 100% nas vendas e gestão.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Serviços -->
    <section id="servicos" class="py-24 bg-white relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <span class="font-tech text-ne4x-secondary font-bold tracking-widest text-sm mb-2 block">
                    // SOLUÇÕES COMPLETAS
                </span>
                <h2 class="font-ubuntu text-3xl lg:text-4xl text-ne4x-dark font-bold">
                    O que fazemos pela sua empresa
                </h2>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="relative bg-white border border-gray-200 rounded-2xl p-8 group hover:border-ne4x-primary transition-colors duration-300 shadow-sm hover:shadow-xl overflow-hidden cursor-pointer">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-ne4x-primary scale-y-0 group-hover:scale-y-100 origin-bottom transition-transform duration-300 rounded-l-2xl"></div>
                    <h3 class="font-ubuntu font-bold text-2xl text-ne4x-dark mb-4 group-hover:text-ne4x-primary transition-colors">Abertura de Empresa</h3>
                    <p class="text-gray-600 text-lg mb-6">
                        Abra seu CNPJ sem sair de casa e sem pagar honorários contábeis. Processo ágil para você começar a faturar rápido.
                    </p>
                    <a href="#contato" class="inline-flex items-center gap-2 font-ubuntu text-sm font-bold text-ne4x-primary">
                        Saber mais <i class="ph ph-arrow-right"></i>
                    </a>
                </div>

                <div class="relative bg-white border border-gray-200 rounded-2xl p-8 group hover:border-ne4x-primary transition-colors duration-300 shadow-sm hover:shadow-xl overflow-hidden cursor-pointer">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-ne4x-primary scale-y-0 group-hover:scale-y-100 origin-bottom transition-transform duration-300 rounded-l-2xl"></div>
                    <h3 class="font-ubuntu font-bold text-2xl text-ne4x-dark mb-4 group-hover:text-ne4x-primary transition-colors">Troca de Contador</h3>
                    <p class="text-gray-600 text-lg mb-6">
                        Insatisfeito? Nós cuidamos de toda a burocracia da migração. Você só precisa nos avisar, o resto é com a Ne4x.
                    </p>
                    <a href="#contato" class="inline-flex items-center gap-2 font-ubuntu text-sm font-bold text-ne4x-primary">
                        Saber mais <i class="ph ph-arrow-right"></i>
                    </a>
                </div>

                <div class="relative bg-white border border-gray-200 rounded-2xl p-8 group hover:border-ne4x-primary transition-colors duration-300 shadow-sm hover:shadow-xl overflow-hidden cursor-pointer">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-ne4x-primary scale-y-0 group-hover:scale-y-100 origin-bottom transition-transform duration-300 rounded-l-2xl"></div>
                    <h3 class="font-ubuntu font-bold text-2xl text-ne4x-dark mb-4 group-hover:text-ne4x-primary transition-colors">Contabilidade Consultiva</h3>
                    <p class="text-gray-600 text-lg mb-6">
                        Gestão fiscal, contábil e DP completos. Relatórios gerenciais que ajudam você a tomar decisões baseadas em dados.
                    </p>
                    <a href="#contato" class="inline-flex items-center gap-2 font-ubuntu text-sm font-bold text-ne4x-primary">
                        Saber mais <i class="ph ph-arrow-right"></i>
                    </a>
                </div>

                <div class="relative bg-white border border-gray-200 rounded-2xl p-8 group hover:border-ne4x-primary transition-colors duration-300 shadow-sm hover:shadow-xl overflow-hidden cursor-pointer">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-ne4x-primary scale-y-0 group-hover:scale-y-100 origin-bottom transition-transform duration-300 rounded-l-2xl"></div>
                    <h3 class="font-ubuntu font-bold text-2xl text-ne4x-dark mb-4 group-hover:text-ne4x-primary transition-colors">BPO Financeiro</h3>
                    <p class="text-gray-600 text-lg mb-6">
                        Gestão de contas a pagar, contas a receber, emissão de notas e conciliação bancária. Seu departamento financeiro terceirizado.
                    </p>
                    <a href="#contato" class="inline-flex items-center gap-2 font-ubuntu text-sm font-bold text-ne4x-primary">
                        Saber mais <i class="ph ph-arrow-right"></i>
                    </a>
                </div>

                <div class="relative bg-white border border-gray-200 rounded-2xl p-8 group hover:border-ne4x-primary transition-colors duration-300 shadow-sm hover:shadow-xl overflow-hidden cursor-pointer">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-ne4x-primary scale-y-0 group-hover:scale-y-100 origin-bottom transition-transform duration-300 rounded-l-2xl"></div>
                    <h3 class="font-ubuntu font-bold text-2xl text-ne4x-dark mb-4 group-hover:text-ne4x-primary transition-colors">Migração MEI para ME</h3>
                    <p class="text-gray-600 text-lg mb-6">
                        Sua empresa cresceu? Fazemos o desenquadramento do MEI de forma segura, garantindo o melhor regime tributário.
                    </p>
                    <a href="#contato" class="inline-flex items-center gap-2 font-ubuntu text-sm font-bold text-ne4x-primary">
                        Saber mais <i class="ph ph-arrow-right"></i>
                    </a>
                </div>

                <div class="relative bg-white border border-gray-200 rounded-2xl p-8 group hover:border-ne4x-primary transition-colors duration-300 shadow-sm hover:shadow-xl overflow-hidden cursor-pointer">
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-ne4x-primary scale-y-0 group-hover:scale-y-100 origin-bottom transition-transform duration-300 rounded-l-2xl"></div>
                    <h3 class="font-ubuntu font-bold text-2xl text-ne4x-dark mb-4 group-hover:text-ne4x-primary transition-colors">Certificado Digital</h3>
                    <p class="text-gray-600 text-lg mb-6">
                        Emissão rápida e suporte para o seu e-CNPJ ou e-CPF, essencial para as transações digitais do seu negócio.
                    </p>
                    <a href="#contato" class="inline-flex items-center gap-2 font-ubuntu text-sm font-bold text-ne4x-primary">
                        Saber mais <i class="ph ph-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. Especialidades (Marquee) -->
    <section class="py-16 bg-ne4x-darker overflow-hidden border-y border-ne4x-primary/20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-8 text-center">
            <h2 class="font-ubuntu text-2xl text-white font-bold">
                Especialistas no <span class="text-ne4x-primary">seu</span> modelo de negócio
            </h2>
        </div>
        
        <div class="relative flex overflow-x-hidden group">
            <div class="flex animate-marquee whitespace-nowrap py-4">
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; Clínicas e Médicos /&gt;</span>
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; Tech & Devs /&gt;</span>
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; E-commerce /&gt;</span>
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; Infoprodutores /&gt;</span>
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; Prestadores de Serviço /&gt;</span>
            </div>
            <div class="flex animate-marquee whitespace-nowrap py-4 absolute top-0" style="animation-delay: -12.5s">
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; Clínicas e Médicos /&gt;</span>
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; Tech & Devs /&gt;</span>
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; E-commerce /&gt;</span>
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; Infoprodutores /&gt;</span>
                <span class="mx-6 text-3xl font-tech text-gray-400 opacity-50 hover:opacity-100 hover:text-ne4x-primary transition-all cursor-default">&lt; Prestadores de Serviço /&gt;</span>
            </div>
        </div>
    </section>

    <!-- 5. Jornada / Passo a Passo -->
    <section id="jornada" class="py-24 bg-ne4x-light">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <span class="font-tech text-ne4x-primary font-bold tracking-widest text-sm mb-2 block">
                    // JORNADA DO CLIENTE
                </span>
                <h2 class="font-ubuntu text-3xl lg:text-4xl text-ne4x-dark font-bold">
                    Começar é mais simples do que parece
                </h2>
                <p class="text-gray-600 mt-4">Nós tiramos o peso da burocracia das suas costas em 3 etapas fáceis.</p>
            </div>

            <div class="relative border-l-2 border-ne4x-primary/30 ml-4 md:ml-0 md:pl-0">
                <div class="mb-12 relative pl-10 md:pl-0 md:flex md:justify-between md:items-center group">
                    <div class="md:w-5/12 text-right hidden md:block">
                        <h3 class="font-ubuntu text-2xl font-bold text-ne4x-dark mb-2">Contato Rápido</h3>
                        <p class="text-gray-600">Um bate-papo sem compromisso pelo WhatsApp para entendermos o seu momento.</p>
                    </div>
                    <div class="absolute left-[-9px] md:left-1/2 md:-ml-[20px] top-0 md:top-auto w-10 h-10 bg-white border-4 border-ne4x-light text-ne4x-primary font-tech font-bold flex items-center justify-center rounded-full shadow-md group-hover:bg-ne4x-primary group-hover:text-white transition-colors z-10 text-xl">
                        1
                    </div>
                    <div class="md:w-5/12 md:pl-12">
                        <h3 class="font-ubuntu text-2xl font-bold text-ne4x-dark mb-2 md:hidden">Contato Rápido</h3>
                        <p class="text-gray-600 md:hidden">Um bate-papo sem compromisso pelo WhatsApp para entendermos o seu momento.</p>
                        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 hidden md:block opacity-75 group-hover:opacity-100 transition-opacity">
                            <i class="ph ph-whatsapp-logo text-3xl text-green-500 mb-2"></i>
                            <p class="text-sm text-gray-500 font-tech">Diagnóstico inicial gratuito.</p>
                        </div>
                    </div>
                </div>

                <div class="mb-12 relative pl-10 md:pl-0 md:flex md:justify-between md:items-center group">
                    <div class="md:w-5/12 text-right hidden md:block">
                        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 opacity-75 group-hover:opacity-100 transition-opacity inline-block text-left">
                            <i class="ph ph-file-text text-3xl text-ne4x-primary mb-2"></i>
                            <p class="text-sm text-gray-500 font-tech">Documentação e legalização.</p>
                        </div>
                    </div>
                    <div class="absolute left-[-9px] md:left-1/2 md:-ml-[20px] top-0 md:top-auto w-10 h-10 bg-white border-4 border-ne4x-light text-ne4x-primary font-tech font-bold flex items-center justify-center rounded-full shadow-md group-hover:bg-ne4x-primary group-hover:text-white transition-colors z-10 text-xl">
                        2
                    </div>
                    <div class="md:w-5/12 md:pl-12">
                        <h3 class="font-ubuntu text-2xl font-bold text-ne4x-dark mb-2">Nós resolvemos a burocracia</h3>
                        <p class="text-gray-600">Seja na Junta Comercial para abrir ou comunicando seu antigo contador para a migração. O trabalho chato é nosso.</p>
                    </div>
                </div>

                <div class="relative pl-10 md:pl-0 md:flex md:justify-between md:items-center group">
                    <div class="md:w-5/12 text-right hidden md:block">
                        <h3 class="font-ubuntu text-2xl font-bold text-ne4x-dark mb-2">Aceleração</h3>
                        <p class="text-gray-600">Sua empresa regularizada. Agora você tem acesso a relatórios, suporte humanizado e pode focar em vender.</p>
                    </div>
                    <div class="absolute left-[-9px] md:left-1/2 md:-ml-[20px] top-0 md:top-auto w-10 h-10 bg-white border-4 border-ne4x-light text-ne4x-primary font-tech font-bold flex items-center justify-center rounded-full shadow-md group-hover:bg-ne4x-primary group-hover:text-white transition-colors z-10 text-xl">
                        3
                    </div>
                    <div class="md:w-5/12 md:pl-12">
                        <h3 class="font-ubuntu text-2xl font-bold text-ne4x-dark mb-2 md:hidden">Aceleração</h3>
                        <p class="text-gray-600 md:hidden">Sua empresa regularizada. Agora você tem acesso a relatórios, suporte humanizado e pode focar em vender.</p>
                        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100 hidden md:block opacity-75 group-hover:opacity-100 transition-opacity">
                            <i class="ph ph-rocket-launch text-3xl text-ne4x-primary mb-2"></i>
                            <p class="text-sm text-gray-500 font-tech">Pronto para escalar.</p>
                        </div>
                    </div>
                </div>
                <div class="hidden md:block absolute left-1/2 top-0 bottom-0 w-0.5 bg-ne4x-primary/30 -ml-px z-0"></div>
            </div>
        </div>
    </section>

    <!-- 6. Rodapé e Contato -->
    <footer id="contato" class="bg-ne4x-darker text-white pt-24 pb-12 border-t-4 border-ne4x-primary">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center mb-20">
            <h2 class="font-ubuntu text-4xl lg:text-5xl font-bold mb-6">
                Pronto para escalar os <span class="text-ne4x-primary">resultados</span> da sua empresa?
            </h2>
            <p class="text-gray-400 text-xl mb-10 max-w-2xl mx-auto font-economica">
                Junte-se às centenas de empresas que já modernizaram sua gestão. Fale com nossos especialistas agora mesmo.
            </p>
            <a href="https://wa.me/5511999999999" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-3 bg-ne4x-primary hover:bg-ne4x-primaryHover text-white px-10 py-5 rounded-full font-ubuntu font-bold text-lg shadow-[0_0_30px_rgba(22,114,184,0.4)] hover:shadow-[0_0_45px_rgba(22,114,184,0.7)] transition-all transform hover:scale-105">
                <i class="ph ph-whatsapp-logo text-3xl"></i> Falar com um Especialista
            </a>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 border-t border-white/10 pt-12">
            <div class="flex flex-col md:flex-row justify-between items-center text-xs text-gray-500">
                <div>
                    &copy; <?= date('Y') ?> Ne4x Contabilidade & Tecnologia. Construído sobre o <strong>ne4x-framework</strong>.
                </div>
                <div class="flex gap-4 mt-4 md:mt-0">
                    <a href="/templates" class="text-sky-400 hover:underline">Ver Galeria de Templates</a>
                    <a href="/painel" class="text-sky-400 hover:underline">Painel Administrativo</a>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>

