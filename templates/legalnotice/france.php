<div id="contentTable">
    <div class="breadcrumb" data-html2canvas-ignore>
        <div class="crumb svg crumbhome">
            <a href="<?php echo($_['url']['index']); ?>" class="icon-home"></a>
            <span style="display: none;"></span>
        </div>
        <div class="crumb svg crumbhome">
            <span>🇫🇷 <?php p($l->t('France')); ?></span>
        </div>
    </div>
    <div>
        <p><b><?php p($l->t('Last updated on 16 May 2022')); ?></b></p>
        <p><b><?php p($l->t('Invoicing rules and the main legal and accounting obligations for micro-entrepreneurs, sole traders and self-employed professionals working in France.')); ?></b></p>
        <ul style="list-style:square;padding-left:50px;margin-top:10px;margin-bottom:20px;">
            <li><?php p($l->t('Micro-entrepreneurs, sole traders and self-employed professionals working in France must follow the rules for preparing and issuing invoices (section 1).')); ?></li>
            <li><?php p($l->t('They must keep an expense book and a purchases register (section 2).')); ?></li>
            <li><?php p($l->t('They must file declarations with the French authorities according to their circumstances and the goods and services they supply (section 3).')); ?></li>
        </ul>
        <hr/>
        <h2><?php p($l->t('1. Invoicing rules')); ?></h2>
        <p><?php p($l->t('Micro-entrepreneurs, sole traders and self-employed professionals operating as sole proprietors in France must include certain information on their invoices.')); ?></p>

        <h3><?php p($l->t('1.1. Business details required in the invoice header or footer')); ?></h3>

            <p><?php p($l->t('Invoices must include the following details about the service provider or seller.')); ?></p>
            <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('If you operate as an individual, whether as a micro-entrepreneur, sole trader or self-employed professional, include the following details.')); ?></li>
                <li><?php p($l->t('Your given names and surname, followed by “micro-entreprise”, “entreprise individuelle” or “EI”, and your trading name if you have one.')); ?></li>
                <li><?php p($l->t('Since 15 May 2022, sole traders and self-employed professionals must use a business name that includes their surname or customary name, immediately preceded or followed by “entrepreneur individuel” or “EI” (Decree No. 2022-725 of 28 April 2022 implementing the Act of 14 February 2022 on self-employment).')); ?></li>
                <li><?php p($l->t('If you operate a micro-enterprise, the wording “micro entreprise” is recommended.')); ?></li>
                <li><?php p($l->t('Your business address (French General Tax Code, Annex II, Article 242 nonies A, 1° and Commercial Code, Article L.441-3).')); ?></li>
                <li><?php p($l->t('Including your SIRET number, although optional, is strongly recommended (Commercial Code, Article R.123-237).')); ?></li>
                <li><?php p($l->t('If you are liable for VAT or carry out intra-EU transactions, your intra-EU VAT number (General Tax Code, Annex II, Article 242 nonies A, 2°).')); ?></li>
                <li><?php p($l->t('If you subscribed to the Visa Fiscal scheme through an approved accountant or management association, state your membership and whether you accept payment by cheque or bank card (General Tax Code, Annex II, Article 371 Y). This provision no longer applies from 2023.')); ?></li>
            </ul>

        <h3><?php p($l->t('1.2. Customer details required at the top right of the invoice')); ?></h3>

            <p><?php p($l->t('Invoices must include the following customer details.')); ?></p>
            <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('The customer’s name and address (General Tax Code, Annex II, Article 242 nonies A, 1° and Commercial Code, Article L.441-3).')); ?></li>
                <li><?php p($l->t('The customer’s intra-EU VAT number if they are a taxable person established in another EU Member State (General Tax Code, Annex II, Article 242 nonies A, 2°).')); ?></li>
            </ul>

        <h3><?php p($l->t('1.3. Information required in the body of the invoice about the goods or services supplied')); ?></h3>
            <p><?php p($l->t('Invoices must include the following details about the goods or services supplied.')); ?></p>
            <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('The invoice date (General Tax Code, Annex II, Article 242 nonies A, 6°). In principle, issue the invoice on the day the service is completed (Commercial Code, Article L.441-9).')); ?></li>
                <li><?php p($l->t('The invoice number. Number invoices in a continuous chronological sequence (General Tax Code, Annex II, Article 242 nonies A, 7°).')); ?></li>
                <li><?php p($l->t('A precise description of the services supplied and their quantity (General Tax Code, Annex II, Article 242 nonies A, 8°).')); ?></li>
                <li><?php p($l->t('The unit price before tax.')); ?></li>
                <li><?php p($l->t('Any price reduction earned by the date of the service and directly related to it (General Tax Code, Annex II, Article 242 nonies A, 9° and Commercial Code, Article L.441-3).')); ?></li>
                <li><?php p($l->t('If VAT applies, the applicable rate (usually 20%%), VAT payable, amounts outside the scope of VAT such as disbursements, and the total including tax (net amount payable). See General Tax Code, Annex II, Article 242 nonies A, 11°.')); ?></li>
                <li><?php p($l->t('Certain transactions require specific VAT wording (General Tax Code, Annex II, Article 242 nonies A, 12° and 13°).')); ?></li>
                <ul style="list-style:circle;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                    <li><?php p($l->t('If you qualify for the French VAT exemption, use “TVA non applicable – article 293 B du CGI”.')); ?></li>
                    <li><?php p($l->t('If your customer is a taxable person established in the EU, use “Autoliquidation” (reverse charge).')); ?></li>
                    <li><?php p($l->t('If your customer is established outside the EU, use “TVA non applicable – articles 259 et s. du CGI”.')); ?></li>
                </ul>
                <li><?php p($l->t('The payment due date (Commercial Code, Articles L.441-9 and L.441-10). This guidance describes “payable à réception” as payment within 30 days. The parties may agree a longer term of 45 days from month-end or 60 calendar days from the invoice date.')); ?></li>
                <li><?php p($l->t('The payment terms, including whether an early-payment discount applies (Commercial Code, Article L.441-9).')); ?></li>
                <li><?php p($l->t('The penalties for late payment (Commercial Code, Article L.441-10).')); ?></li>
                <li><?php p($l->t('The late-payment penalty rate cannot be lower than three times the statutory interest rate. The order of 15 June 2020 set the statutory rate for the second half of 2020 at 0.84%%.')); ?></li>
                <li><?php p($l->t('The fixed sum payable to the creditor for recovery costs in the event of late payment is €40 (Act No. 2012-387 of 22 March 2012, Article 121 II, and Commercial Code, Article D.441-5). This charge does not apply to consumer customers. See Article 121 of that Act on simplifying the law and reducing administrative formalities, and Decree No. 2012-1115 of 2 October 2012 on the fixed recovery charge for commercial transactions under Article L.441-6 of the Commercial Code.')); ?></li>
            </ul>

            <h3><?php p($l->t('1.4. Issuing the invoice')); ?></h3>
            <p><?php p($l->t('Prepare paper invoices in duplicate.')); ?> </p>
            <p><?php p($l->t('Invoices may be digitised or issued electronically. The service provider or seller must be able to prove that they issued the invoice, and both the customer and the tax authority must be able to read it easily.')); ?></p>

            <h3><?php p($l->t('1.5. How long to keep invoices')); ?></h3>

            <p><?php p($l->t('For accounting purposes, keep invoices for 10 years after the financial year closes.')); ?></p>
            <p><?php p($l->t('For tax purposes, keep books, registers, documents and supporting records subject to the authorities’ rights of access, investigation and inspection for six years. In the case of concealed activity, the right of access extends to 10 years.')); ?></p>
            <p><?php p($l->t('The guidance therefore recommends keeping invoices for at least 10 years after the financial year closes.')); ?></p>

            <h3><?php p($l->t('1.6. Penalties for missing mandatory invoice details')); ?></h3>

            <p><?php p($l->t('Breaches of invoicing rules can have three consequences.')); ?></p>
            <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('An administrative fine of €75,000 for an individual or €375,000 for a legal entity (Commercial Code, Article L.441-9).')); ?></li>
                <li><?php p($l->t('A tax fine of €15 for each omission or inaccuracy on an invoice or equivalent document. The total fine for one invoice cannot exceed one quarter of the amount invoiced or that should have been invoiced (General Tax Code, Article 1737 II).')); ?></li>
                <li><?php p($l->t('The customer’s right to deduct VAT may be challenged. In practice, this is often the most serious consequence for customers.')); ?></li>
            </ul>
        <hr/>
        <h2><?php p($l->t('2. Keeping a receipts book and purchases register')); ?></h2>
        <h3><?php p($l->t('2.1. The receipts book')); ?></h3>
            <p><?php p($l->t('Micro-entrepreneurs, other business owners and self-employed professionals taxed under the BIC or BNC regimes must keep receipts and purchases books available for a tax inspection. The receipts book records all payments received in chronological order. Receipts recorded for a calendar year must not be changed or deleted. The tax authority must be able to verify actual receipts and detect concealed income or VAT fraud. Keep invoices and supporting documents for at least 10 years. All receipts entered in the book must also have been recorded in a bank account dedicated to the micro-entrepreneur’s business.')); ?></p>
            <p><?php p($l->t('Record receipts in chronological order and include the following details.')); ?></p>
            <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('The amount and source of each receipt, including the name of the customer or commissioning company.')); ?></li>
                <li><?php p($l->t('The payment method, such as cash, cheque, bank card, a payment gateway such as Stripe®, or bank transfer.')); ?></li>
                <li><?php p($l->t('A reference to the supporting document, such as the invoice number, expense claim or till receipt.')); ?></li>
            </ul>
            <p><?php p($l->t('Cash payments from an individual to a business or between businesses are permitted up to €1,000 (Monetary and Financial Code, Articles D112-3 and R112-5). The limit rises to €15,000 for a personal purchase, such as a vehicle for private use, if the buyer is tax-resident abroad. The limit does not apply to people with no other means of payment or no bank account. A cash receipt above the limit may attract the tax authority’s attention.')); ?></p>

            <p><?php p($l->t('Business owners can choose how to keep the receipts book, using one of the following methods.')); ?></p>
            <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('Ask a bookkeeper or chartered accountant to prepare the book from your statements and bank transactions. You remain responsible for keeping all supporting documents.')); ?></li>
                <li><?php p($l->t('Use a paper book. Stationers sell ruled or preprinted receipts books in which you can enter all information by hand.')); ?></li>
                <li><?php p($l->t('Use Excel or another spreadsheet as the digital equivalent of the paper book. Record each payment received and retain the supporting documents. You can import or paste bank statement data from OFX or CSV files.')); ?></li>
                <li><?php p($l->t('Use a script or dedicated software. Some accounting and business applications generate the book by importing and classifying bank transactions automatically.')); ?></li>
            </ul>

        <h3><?php p($l->t('2.2. The purchases register')); ?></h3>
            <p><?php p($l->t('The purchases register records all business expenditure, the payment method for each purchase and the supporting documents. Micro-entrepreneurs must keep it if they sell accommodation, merchandise, supplies or food for consumption on the premises or to take away.')); ?></p>
        <br/><hr/>
        <h2><?php p($l->t('3. Other obligations of micro-entrepreneurs, sole traders and self-employed professionals')); ?></h2>

        <h3><?php p($l->t('3.1. Reporting micro-enterprise receipts at autoentrepreneur.urssaf.fr')); ?></h3>

        <p><?php p($l->t('Individuals under the micro-enterprise tax regime must declare their turnover quarterly. The declaration can be made by post or online through the official micro-entrepreneur portal.')); ?></p>

        <p><a href="https://www.autoentrepreneur.urssaf.fr/portail/accueil.html"><?php p($l->t('Urssaf micro-entrepreneur portal')); ?></a><br/>
            <a href="https://www.autoentrepreneur.urssaf.fr/portail/accueil/une-question/toutes-les-fiches-pratiques/declarer-et-payer-mes-cotisation.html"><?php p($l->t('How to declare and pay contributions')); ?></a></p>

        <p><?php p($l->t('Online filing is compulsory once turnover exceeds half the statutory ceiling (€72,600 before tax for services and €176,200 before tax for commercial activities). Micro-entrepreneurs must also pay social contributions. The guidance describes quarterly payment when declaring turnover or annual payment for those who have opted for the final income tax payment scheme. The ACRE scheme can exempt micro-entrepreneurs from social contributions.')); ?></p>

        <p><?php p($l->t('The micro-enterprise regime applies while annual turnover before tax, based on sums actually received from 1 January to 31 December, stays within the following thresholds.')); ?></p>
            <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('For trade and accommodation, including hotels, guest rooms, rural holiday lets classified as furnished tourist accommodation, and furnished tourist accommodation, the threshold is €176,200.')); ?></li>
                <li><?php p($l->t('For service providers and self-employed professionals, the threshold is €72,600.')); ?></li>
        </ul>
        <p><?php p($l->t('For a business started during the year, adjust the thresholds in proportion to the operating period, except for seasonal businesses. Above these thresholds, the micro-enterprise regime is unavailable.')); ?> <a href="https://entreprendre.service-public.fr/vosdroits/F23267">https://entreprendre.service-public.fr/vosdroits/F23267</a></p>

        <h3><?php p($l->t('3.2. Reporting sole-trader income on the supplementary income tax form')); ?></h3>

        <p><?php p($l->t('When filing the annual income tax return, sole traders must complete supplementary form 2042 C Pro to declare their self-employment income.')); ?> <a href="https://entreprendre.service-public.fr/vosdroits/F23267">entreprendre.service-public.fr</a></p>

        <h3><?php p($l->t('3.3. VAT declarations for certain sales and services within and outside the EU')); ?></h3>

        <p><?php p($l->t('A sole trader or self-employed professional has an intra-EU VAT number.')); ?></p>

        <p><?php p($l->t('Micro-entrepreneurs covered by the VAT exemption generally have no VAT reporting obligations. They must, however, request an intra-EU VAT number from their business tax office if they supply or buy the following.')); ?></p>
        <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('Intra-EU goods from a taxable person established in another EU Member State, for more than €10,000 a year.')); ?></li>
                <li><?php p($l->t('Intra-EU services of any value.')); ?></li>
        </ul>

        <p><?php p($l->t('In this situation, an invoice for goods or services supplied to a business in an EU Member State must include the wording “Exonération de TVA, article ter 262 du CGI”.')); ?>
            <br/><?php p($l->t('A micro-entrepreneur becomes liable for VAT in three situations.')); ?></p>
            <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('They may waive the VAT exemption while keeping micro-entrepreneur status and opt into VAT from the start of trading to retain the right to deduct input VAT. The option may be exercised at any time and takes effect on the first day of that month. It is valid for two years and renews automatically for another two years.')); ?></li>
                <li><?php p($l->t('They may give up both the simplified micro-enterprise tax regime and the VAT exemption and choose the simplified or standard actual-profit regime. They can then charge VAT and deduct VAT billed by suppliers. Send a letter stating the option to the business tax office responsible for the business.')); ?></li>
                <li><?php p($l->t('They may lose micro-entrepreneur status by exceeding the turnover thresholds.')); ?></li>
            </ul>

        <h4><?php p($l->t('3.3.1. Reporting sales and services within the EU')); ?></h4>
        <p><?php p($l->t('For intra-EU sales and services, both the supplier’s and the customer’s intra-EU VAT numbers must appear on the invoice for reverse charging.')); ?></p>
        <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
            <li><?php p($l->t('If VAT applies, include the rate, VAT payable, amounts outside the scope of VAT such as disbursements, and the total including tax (net amount payable). See General Tax Code, Annex II, Article 242 nonies A, 11°.')); ?></li>
            <li><?php p($l->t('Certain transactions require specific VAT wording (General Tax Code, Annex II, Article 242 nonies A, 12° and 13°).')); ?></li>
            <ul style="list-style:circle;padding-left:50px;margin-top:20px;margin-bottom:20px;">
                <li><?php p($l->t('If you qualify for the French VAT exemption, use “TVA non applicable – article 293 B du CGI”.')); ?></li>
                <li><?php p($l->t('If your customer is a taxable person established in the EU, use “Autoliquidation” (reverse charge).')); ?></li>
                <li><?php p($l->t('For a customer outside the EU, use “TVA non applicable – articles 259 et s. du CGI”.')); ?></li>
            </ul>
            <li><?php p($l->t('File a European Declaration of Services (DES) on the French customs website (https://www.douane.gouv.fr/professionnels) before the tenth day of the month following the invoice. Failure to file may result in substantial penalties.')); ?></li>
        </ul>

        <p>
        <?php p($l->t('Visit this website')); ?> <a href="https://entreprendre.service-public.fr/vosdroits/F33340">https://entreprendre.service-public.fr/vosdroits/F33340</a><br/>
        <?php p($l->t('Visit this website')); ?> <a href="https://www.douane.gouv.fr/fiche/notions-essentielles-sur-la-declaration-dechanges-de-biens">https://www.douane.gouv.fr/fiche/notions-essentielles-sur-la-declaration-dechanges-de-biens</a>
        </p>
        <br/>
        <h4><?php p($l->t('3.3.2. Reporting certain services supplied outside the EU')); ?></h4>

        <p><?php p($l->t('For sales and services to customers outside the EU, the invoice should not show VAT. However, the business, including a micro-enterprise, may have to declare VAT on services supplied outside the EU on the French customs website (https://www.douane.gouv.fr/professionnels). This depends on whether the customer is a business or a private individual, and on the place and type of service.')); ?></p>
        <p><?php p($l->t('The application of French VAT depends on the activity, the place of supply and the type of service provided by the business established in France.')); ?></p>
        <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
            <li><?php p($l->t('Cultural, artistic, sporting, scientific, educational and entertainment services outside the EU: if the service takes place in France, French VAT applies to admission fees. The other services are subject to VAT in the buyer’s country.')); ?></li>
            <li><?php p($l->t('Passenger transport outside the EU: apply VAT in the country where the greatest part of the journey took place. If more than half of the distance was travelled in France, French VAT applies.')); ?></li>
            <li><?php p($l->t('Services relating to real estate outside the EU: if the property is in France, French VAT applies.')); ?></li>
            <li><?php p($l->t('Short-term hire of a means of transport outside the EU: if the vehicle is made available in France at the start of the hire, French VAT applies.')); ?></li>
            <li><?php p($l->t('Food and drink for consumption on the premises outside the EU: the applicable VAT depends on the country where the sale actually takes place.')); ?></li>
            <li><?php p($l->t('Work on movable tangible property outside the EU: the applicable VAT depends on where the property is located. If it is in France, French VAT applies.')); ?></li>
        </ul>

        <h3><?php p($l->t('3.4. Other legal and accounting obligations of micro-entrepreneurs and business owners')); ?></h3>
        <h4><?php p($l->t('3.4.1. Cash register software')); ?></h4>
            <p><b><?php p($l->t('The Gestion application is not cash register software certified by the French state or eligible for a security attestation from the publisher.')); ?></b>
            <?php p($l->t('Article 286-I-3° bis of the General Tax Code requires a person liable for VAT who uses cash register software or a till system to meet requirements for inalterability, security, retention and archiving so the tax authority can carry out checks. Compliance with all four requirements may be demonstrated by a certificate from an accredited body or an individual attestation from the software publisher. This obligation applies to individuals and legal entities liable for VAT, in any sector, who use cash register software or a till system to supply goods or services to private customers without issuing invoices.')); ?></p>

        <p><b><?php p($l->t('The following are exempt from the obligation to use cash register software.')); ?></b></p>
        <ul style="list-style:square;padding-left:50px;margin-top:20px;margin-bottom:20px;">
            <li><?php p($l->t('Taxable persons whose transactions are exclusively with other businesses (B2B), where invoicing is compulsory.')); ?></li>
            <li><?php p($l->t('Taxable persons covered by the basic VAT exemption in Article 293 B of the General Tax Code, including qualifying micro-entrepreneurs.')); ?></li>
            <li><?php p($l->t('Taxable persons under the flat-rate agricultural VAT refund scheme in Articles 298 quater and 298 quinquies of the General Tax Code.')); ?></li>
            <li><?php p($l->t('Taxable persons whose transactions are exclusively exempt from VAT, whether within or outside the EU.')); ?></li>
        </ul>

        <p><?php p($l->t('The French government provides an online tool to help determine whether your business must use cash register software.')); ?>
            <br/><?php p($l->t('Cash register decision tree')); ?> <a href="https://www.impots.gouv.fr/portail/suis-je-oblige-davoir-un-logiciel-de-caisse-securise">https://www.impots.gouv.fr/portail/suis-je-oblige-davoir-un-logiciel-de-caisse-securise</a>
            <br/><?php p($l->t('Visit the government website')); ?> <a href="https://www.impots.gouv.fr/professionnel/questions/quel-est-le-champ-dapplication-de-lobligation-de-detenir-un-logiciel-de"> https://www.impots.gouv.fr/professionnel/questions/quel-est-le-champ-dapplication-de-lobligation-de-detenir-un-logiciel-de</a>
        </p>
        <br/>
        <h4><?php p($l->t('3.4.2. Insurance')); ?></h4>
        <p><?php p($l->t('Business owners, including micro-entrepreneurs, must also take out professional liability insurance against damage such as loss of customer data or technical failure. For craft and construction activities, they must also take out ten-year liability insurance against damage arising within ten years after delivery of the work. Depending on the sector, other professional insurance may be compulsory or optional.')); ?></p>
        <br/>
        <h4><?php p($l->t('3.4.3. Dedicated bank account')); ?></h4>
        <p><?php p($l->t('Micro-entrepreneurs whose annual turnover exceeds €10,000 for two consecutive calendar years must open a bank account dedicated to their business.')); ?></p>

        <hr/>
        <p><a href="https://www.avocat-rainio.com"><?php p($l->t('By %s, lawyer', ['Timo RAINIO'])); ?></a>
            <br/><b>Cabinet d’Avocats Rainio</b> <?php p($l->t('Business and company law, employment law and digital law')); ?>
            <br/><?php p($l->t('Our practice areas are listed on our website')); ?> <a href="https://www.avocat-rainio.com/competences-avocat-lyon.html">https://www.avocat-rainio.com/competences-avocat-lyon.html</a>
            <br/> <?php p($l->t('Licence: AGPL v3')); ?>
        </p>
    </div>
</div>
