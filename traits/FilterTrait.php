<?php

namespace APP\plugins\generic\arts\traits;

trait FilterTrait
{
    function filter($fun, $param, $data)
    {
        $paramparts = array_values(array_filter(array_map('trim', explode(',', (string) $param)), 'strlen'));

        if (count($paramparts) === 0) {
            return;
        }

        $paramsFormated = $paramparts;
        switch ($fun) {
            case 'year':                                        //issues
                if (is_callable([$data, 'filterByYears'])) {
                    $data->filterByYears($paramsFormated);
                } else {
                    $this->customfilters[] = [$fun, $param];
                }
                break;
            case 'published':                                   //issues
                $data->filterByPublished($param == "true");
                break;
            case 'hasdois':                                     //issues,submissions
                $data->filterByHasDois($param == "true");
                break;
            case 'volumes':                                     //issues 
                $data->filterByVolumes($paramsFormated);
                break;
            case 'titles':                                      //issues,section
                $data->filterByTitles($paramsFormated);
                break;
            case 'numbers':                                     //issues
                $data->filterByNumbers($paramsFormated);
                break;
            case 'status':                                      //submissions,user                                     
                $data->filterByStatus($paramsFormated);
                break;
            case 'doistatuses':                                 //issues,submissions
                $data->filterByDoiStatuses($paramsFormated);
                break;
            case 'issueids':                                    //issues,submissions
                $data->filterByIssueIds($paramsFormated);
                break;
            case 'urlpath':                                     //issues
                $data->filterByUrlPath($param);
                break;
            case 'categoryid':                                  //submissions
                $data->filterByCategoryIds($paramsFormated);
                break;
            case 'daysinactive':                                //submissions
                $data->filterByDaysInactive(intval($param));
                break;
            case 'incomplete':                                  //submissions
                $data->filterByIncomplete($param == "true");
                break;
            case 'overdue':                                     //submissions
                $data->filterByOverdue($param == "true");
                break;
            case 'sectionids':                                  //submissions
                $data->filterBySectionIds($paramsFormated);
                break;
            case 'stageids':                                    //submissions,decision
                $data->filterByStageIds($paramsFormated);
                break;
            case 'averagecompletion':                           //user
                $data->filterByAverageCompletion(intval($param));
                break;
            case 'dayssincelastassignment':                     //user
                $data->filterByDaysSinceLastAssignment(intval($param));
                break;
            case 'reviewerrating':                              //user
                $data->filterByReviewerRating(intval($param));
                break;
            case 'reviewsactive':                               //user
                $data->filterByReviewsActive(intval($param));
                break;
            case 'reviewscompleted':                            //user
                $data->filterByReviewsCompleted(intval($param));
                break;
            case 'roleids':                                     //user
                $data->filterByRoleIds($paramsFormated);
                break;
            case 'settings':                                    //user
                $data->filterBySettings($paramsFormated);
                break;
            case 'workflowstageids':                            //user
                $data->filterByWorkflowStageIds($paramsFormated);
                break;
            case 'ips':                                         //institutions
                $data->filterByIps($paramsFormated);
                break;
            case 'decisiontypes':                               //decision
                $data->filterByDecisionTypes($paramsFormated);
                break;
            case 'editorids':                                   //decision 
                $data->filterByEditorIds($paramsFormated);
                break;
            case 'reviewroundids':                              //decision
                $data->filterByReviewRoundIds($paramsFormated);
                break;
            case 'rounds':                                      //decision
                $data->filterByRounds($paramsFormated);
                break;
            case 'submissionids':                               //decision
                $data->filterBySubmissionIds($paramsFormated);
                break;
            case 'affiliation':                                 //author
                $data->filterByAffiliation($paramsFormated);
                break;
            case 'country':                                     //author
                $data->filterByCountry($paramsFormated);
                break;
            case 'includeinbrowse':                             //author
                $data->filterByIncludeInBrowse($param == "true");
                break;
            case 'name':                                        //author
                $data->filterByName($param);
                break;
            case 'publicationids':                              //author
                $data->filterByPublicationIds($paramsFormated);
                break;
            case 'active': //YYYY-MM-DD                         //announcement 
                $data->filterByActive($param);
                break;
            case 'typeids':                                     //announcement
                $data->filterByTypeIds($paramsFormated);
                break;
            case 'abbrevs':                                     //section
                $data->filterByAbbrevs($paramsFormated);
                break;
            case 'contextid':
                $data->filterByContextIds($paramsFormated);
                break;
            default:
                $this->customfilters[] = [$fun, $param];
                break;
        }
    }

    function filterBy($data, $filtername, $value)
    {
        if ($data == null) {
            return "No data";
        }

        if (is_string($data)) {
            return $data;
        }

        $result = [];

        if (strtolower($filtername) === 'year') {
            foreach ($data as $item) {
                $itemArray = (array) $item;
                $publicationId = $itemArray['_data']['publicationId'] ?? $itemArray['publicationId'] ?? null;

                if ($publicationId !== null) {
                    $publication = \APP\facades\Repo::publication()->get($publicationId);
                    if ($publication) {
                        $publicationArray = (array) $publication;
                        $issueId = $publicationArray['_data']['issueId'] ?? $publicationArray['issueId'] ?? null;
                        $datePublished = $publicationArray['_data']['datePublished']
                            ?? $publicationArray['datePublished']
                            ?? null;

                        if ($issueId !== null) {
                            $issue = \APP\facades\Repo::issue()->get($issueId);
                            $issueArray = $issue ? (array) $issue : [];
                            $issueYear = $issueArray['_data']['year'] ?? $issueArray['year'] ?? null;
                            if ($issueYear !== null && (string) $issueYear === (string) $value) {
                                $result[] = $itemArray;
                                continue;
                            }
                        }

                        if ($datePublished && substr((string) $datePublished, 0, 4) === (string) $value) {
                            $result[] = $itemArray;
                        }
                    }
                    continue;
                }

                $submissionId = $itemArray['_data']['id'] ?? $itemArray['id'] ?? null;
                if ($submissionId === null) {
                    continue;
                }

                $publications = \APP\facades\Repo::publication()
                    ->getCollector()
                    ->filterBySubmissionIds([$submissionId])
                    ->getMany();

                foreach ($publications as $publication) {
                    $publicationArray = (array) $publication;
                    $issueId = $publicationArray['_data']['issueId'] ?? $publicationArray['issueId'] ?? null;

                    if ($issueId !== null) {
                        $issue = \APP\facades\Repo::issue()->get($issueId);
                        $issueArray = $issue ? (array) $issue : [];
                        $issueYear = $issueArray['_data']['year'] ?? $issueArray['year'] ?? null;
                        if ($issueYear !== null && (string) $issueYear === (string) $value) {
                            $result[] = $itemArray;
                            break;
                        }
                    }

                    $datePublished = $publicationArray['_data']['datePublished']
                        ?? $publicationArray['datePublished']
                        ?? null;
                    if ($datePublished && substr((string) $datePublished, 0, 4) === (string) $value) {
                        $result[] = $itemArray;
                        break;
                    }
                }
            }
            return $result;
        }

        foreach ($data as $key => $item) {
            $item = (array) $item;

            if (isset($item['_data'][$filtername]['en'])) {
                if (str_contains($filtername, 'date')) {
                    if (substr(strtolower($item['_data'][$filtername]), 0, strlen($value)) == strtolower($value)) {
                        $result[] = $item;
                    }
                } else {
                    if (strtolower(json_encode($item['_data'][$filtername])) == strtolower($value)) {
                        $result[] = $item;
                    }
                }
            } else if (isset($item['_data'][$filtername])) {

                if (str_contains($filtername, 'date')) {
                    if (substr(strtolower($item['_data'][$filtername]), 0, strlen($value)) == strtolower($value)) {
                        $result[] = $item;
                    }
                } else {
                    if (strtolower(json_encode($item['_data'][$filtername])) == strtolower($value)) {
                        $result[] = $item;
                    }
                }
            } else if (isset($item[$filtername])) {
                if (strtolower(json_encode($item[$filtername])) == strtolower($value)) {
                    $result[] = $item;
                }
            }
        }
        return $result;
    }

    function filterReviewersByYear($reviewers, $year)
    {
        $result = [];
        $contextId = $this->getJournalId();

        foreach ($reviewers as $reviewer) {
            $reviewerId = is_object($reviewer) && method_exists($reviewer, 'getId')
                ? $reviewer->getId()
                : ((array) $reviewer)['_data']['id'] ?? ((array) $reviewer)['id'] ?? null;

            if ($reviewerId === null) {
                continue;
            }

            $assignments = \APP\facades\Repo::reviewAssignment()
                ->getCollector()
                ->filterByContextIds([$contextId])
                ->filterByReviewerIds([$reviewerId])
                ->getMany();

            foreach ($assignments as $assignment) {
                $submissionId = $assignment->getSubmissionId();
                if ($submissionId === null) {
                    continue;
                }

                $publications = \APP\facades\Repo::publication()
                    ->getCollector()
                    ->filterBySubmissionIds([$submissionId])
                    ->getMany();

                foreach ($publications as $publication) {
                    $issueId = $publication->getData('issueId');
                    if ($issueId !== null) {
                        $issue = \APP\facades\Repo::issue()->get($issueId);
                        if ($issue && (string) $issue->getData('year') === (string) $year) {
                            $result[] = $reviewer;
                            continue 3;
                        }
                    }

                    $datePublished = $publication->getData('datePublished');
                    if ($datePublished && substr((string) $datePublished, 0, 4) === (string) $year) {
                        $result[] = $reviewer;
                        continue 3;
                    }
                }
            }
        }

        return $result;
    }

    function filterByDate()
    {
    }

    function initFilter($args, $data)
    {
        $this->customfilters = [];

        if (is_array($args)) {
            if (count($args) === 2 && str_contains((string) $args[0], '=') === false) {
                $args = $args[0] . '=' . $args[1];
            } else {
                $args = implode(';', $args);
            }
        }

        if (!is_string($args)) {
            return;
        }

        try {
            foreach (array_filter(array_map('trim', explode(';', $args)), 'strlen') as $filterPart) {
                // Also accept a comma between filters, without breaking comma-separated values.
                $filterParts = preg_split('/,(?=[^,=]+(?:=))/', $filterPart);

                foreach ($filterParts as $singleFilter) {
                    $parts = explode('=', trim($singleFilter), 2);
                    if (count($parts) !== 2) {
                        continue;
                    }

                    $fun = trim($parts[0]);
                    $param = trim($parts[1]);

                    if ($fun === '' || $param === '') {
                        continue;
                    }

                    try {
                        $this->filter($fun, $param, $data);
                    } catch (\Throwable $th) {
                        $this->customfilters[] = [$fun, $param];
                        error_log("Filter could not be applied natively: $fun=$param - " . $th->getMessage());
                    }
                }
            }
        } catch (\Throwable $th) {
            error_log("Error in filter: " . $th->getMessage());
        }
    }
}
