Please read this!

Title for this issue is a **`MANDATORY`** to follow this format

  [incident] Title of incident on j M Y H:i
  
eg:

  [incident] Bad Gateway Error on 08 Feb 2020 16:00
  
Please remove this notice.
------

# Incident Response Report Template

## Information Required

|Item                                                | Details                     |
|----------------------------------------------------|-----------------------------|
|**Reporter Name**                                   | *Mandatory*                 |
|**Reporter Title**                                  | *Mandatory*                 |
|**Date and Time of Incident**                       | *Mandatory*                 |
|**Duration of Incident**                            | *Mandatory*                 |
|**Company Name**                                    | **Razer Merchant Services** |
|**Incident Location/URL**                           | *Mandatory*                 |
|**Reference**                                       | *Mandatory*                 |
|**Date reported to the<br>Senior Management/<br>Risk & Compliance**| *Mandatory*  |
|**Applicable Law and<br> Regulations (if any)**     | <add applicable law and regulation here> |
|**Incident Amount (if any)**                        | <add incident amount if any>             |
|**Incident Trigger point/contact**                  | *Mandatory*                 |
|**Chronology of Incident**                          | *Mandatory* <br> 1. <input here> <br> 2. <input here> <br> 3. <input here> |
|**Root Cause Analysis**                             | *Mandatory* <br> 1. Why: <input here> <br> 2. Why: <input here> <br> 3. Why: <input here> <br> 4. Why: <input here> <br> 5. Why: <input here> |
|**Temporarily Solution**                            | *Mandatory*                 |
|**Permanent Solution**                              | *Mandatory*                 |
|**Action Taken**                                    | *Mandatory*                 |
|**Lesson Learnt**                                   | *Mandatory*                 |
|**Preventive Action**                               | *Mandatory*                 |
|**Recurrence likelihood**                           | *High,Medium,Low*           |
|**Disciplinary Action required**                    | *Yes/No*                    |
|**Comments by<br>Regulatory Compliance or<br>Risk Management (if any)**| <add comment by RC or RM> |
|**Escalate to the<br> Senior Management/<br> Chief Legal &<br> Compliance Officer<br> of Razer Inc.** | *Mandatory* |

*May refer this link to guide how to raise incident report https://git2u.merchant.razer.com/Backend/technical-documentation/-/wikis/Incident-Report-Guideline*

## Screenshot 



## Infra Team Checklist

*Network*  

- [ ] SSL Cert
- [ ] Domain Name (Akamain, CloudFlare)
- [ ] Load Balancer

*Server*

- [ ] Server status *(CPU, Memory, Storage, Network)*
- [ ] Glogger
- [ ] System
- [ ] Service

*Database*

- [ ] Database Status *(Replication Delay, CPU, Memory, database connection)*

## Programmer Team Checklist

- [ ] New Relic APM *(Response Time, Throughput, PHP, Database, Web External)*
- [ ] Queue Worker in Gearman Worker on Payment Server
- [ ] Latest Deployment
- [ ] Source Code or Application Log

## Ops Team Checklist

- [ ] Channel affected details *(How many channels affected, Online or Offline)*
- [ ] Announcement for unexpected downtime for channel affected and inform VIP merchant

/assign me  
/label ~"Type::Incident" ~"Type::documentation"