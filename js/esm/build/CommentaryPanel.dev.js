var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { Fragment, jsxDEV } from "react/jsx-dev-runtime";
/**
 * Root component of the Sideline Learning Coach panel.
 *
 * Mounted by core/react_autoinit through
 * data-react-component="@moodle/lms/mod_sideline/CommentaryPanel", on the view page or inline on
 * the course page. Several panels on one page are independent: each loads only its own activity.
 *
 * @module     mod_sideline/CommentaryPanel
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useCallback, useEffect, useId, useRef, useState } from "react";
import {
  answerQuestion,
  deleteAnswer,
  getCommentary,
  getMyAnswers,
  setConsent,
  setGroupSharing,
  setPersona
} from "./repository";
import { useTypewriter } from "./useTypewriter";
import QuestionForm from "./QuestionForm";
const isSameOriginUrl = /* @__PURE__ */ __name((url) => {
  try {
    return new URL(url, window.location.origin).origin === window.location.origin;
  } catch {
    return false;
  }
}, "isSameOriginUrl");
const Block = /* @__PURE__ */ __name(({ block, typing }) => {
  const { shown, done } = useTypewriter(block.text, typing);
  return /* @__PURE__ */ jsxDEV("div", { className: "mod_sideline-block mb-2", "data-block-key": block.key, children: [
    /* @__PURE__ */ jsxDEV("p", { className: "mb-1", "aria-hidden": "true", "data-region": "typed", children: shown }, void 0, false, {
      fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
      lineNumber: 56,
      columnNumber: 13
    }),
    /* @__PURE__ */ jsxDEV("p", { className: "visually-hidden", "data-region": "full", children: block.text }, void 0, false, {
      fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
      lineNumber: 58,
      columnNumber: 13
    }),
    done && block.actionurl !== "" && isSameOriginUrl(block.actionurl) && /* @__PURE__ */ jsxDEV("a", { className: "btn btn-secondary btn-sm", href: block.actionurl, children: block.actionlabel }, void 0, false, {
      fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
      lineNumber: 60,
      columnNumber: 17
    })
  ] }, void 0, true, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 54,
    columnNumber: 9
  });
}, "Block");
const ConsentGate = /* @__PURE__ */ __name(({ consent, strings, onDecide }) => /* @__PURE__ */ jsxDEV("div", { "data-region": "consent", children: [
  /* @__PURE__ */ jsxDEV("h3", { className: "h5", children: strings.consentTitle }, void 0, false, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 77,
    columnNumber: 9
  }),
  /* @__PURE__ */ jsxDEV("p", { children: strings.consentText }, void 0, false, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 78,
    columnNumber: 9
  }),
  consent === "declined" || consent === "withdrawn" ? /* @__PURE__ */ jsxDEV("p", { children: strings.consentDeclined }, void 0, false, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 79,
    columnNumber: 62
  }) : null,
  /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-primary btn-sm me-2", onClick: () => onDecide(true), children: strings.consentAccept }, void 0, false, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 80,
    columnNumber: 9
  }),
  consent === "not_requested" || consent === "reconsent_required" ? /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-secondary btn-sm", onClick: () => onDecide(false), children: strings.consentDecline }, void 0, false, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 84,
    columnNumber: 13
  }) : null
] }, void 0, true, {
  fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
  lineNumber: 76,
  columnNumber: 5
}), "ConsentGate");
const AnswerList = /* @__PURE__ */ __name(({ answers, strings, onDelete }) => answers.length === 0 ? /* @__PURE__ */ jsxDEV("p", { className: "small", children: strings.answersEmpty }, void 0, false, {
  fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
  lineNumber: 100,
  columnNumber: 31
}) : /* @__PURE__ */ jsxDEV("ul", { className: "list-unstyled small", children: answers.map((a) => /* @__PURE__ */ jsxDEV("li", { className: "mb-2", children: [
  /* @__PURE__ */ jsxDEV("strong", { children: a.prompt }, void 0, false, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 104,
    columnNumber: 17
  }),
  " ",
  a.skipped ? "\u2013" : a.answer,
  /* @__PURE__ */ jsxDEV("br", {}, void 0, false, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 105,
    columnNumber: 17
  }),
  /* @__PURE__ */ jsxDEV("span", { children: [
    strings.answerEffect,
    ": ",
    a.effect
  ] }, void 0, true, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 105,
    columnNumber: 23
  }),
  " ",
  /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-link btn-sm p-0", onClick: () => onDelete(a.questionid), children: strings.answerDelete }, void 0, false, {
    fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
    lineNumber: 106,
    columnNumber: 17
  })
] }, a.questionid, true, {
  fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
  lineNumber: 103,
  columnNumber: 13
})) }, void 0, false, {
  fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
  lineNumber: 101,
  columnNumber: 5
}), "AnswerList");
const CommentaryPanel = /* @__PURE__ */ __name(({ cmid, typing, strings }) => {
  const id = useId();
  const region = useRef(null);
  const [data, setData] = useState(null);
  const [failed, setFailed] = useState(false);
  const [answers, setAnswers] = useState(null);
  const [publish, setPublish] = useState(false);
  const [named, setNamed] = useState(false);
  const [notice, setNotice] = useState("");
  const load = useCallback(async () => {
    setFailed(false);
    try {
      const result = await getCommentary(cmid);
      setData(result);
      setPublish(!!result.sharepublish);
      setNamed(!!result.sharenamed);
    } catch {
      setFailed(true);
    }
  }, [cmid]);
  useEffect(() => {
    load();
  }, [load]);
  const act = /* @__PURE__ */ __name(async (action, done = strings.saved) => {
    try {
      await action();
      await load();
      region.current?.focus();
      setNotice((n) => n === done ? done + "\xA0" : done);
    } catch {
      setFailed(true);
    }
  }, "act");
  const toggleAnswers = /* @__PURE__ */ __name(async () => {
    if (answers !== null) {
      setAnswers(null);
      return;
    }
    try {
      setAnswers((await getMyAnswers(cmid)).answers);
    } catch {
      setFailed(true);
    }
  }, "toggleAnswers");
  let body;
  if (failed) {
    body = /* @__PURE__ */ jsxDEV("div", { role: "alert", children: [
      /* @__PURE__ */ jsxDEV("p", { children: strings.error }, void 0, false, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 177,
        columnNumber: 17
      }),
      /* @__PURE__ */ jsxDEV("button", { type: "button", className: "btn btn-secondary btn-sm", onClick: load, children: strings.retry }, void 0, false, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 178,
        columnNumber: 17
      })
    ] }, void 0, true, {
      fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
      lineNumber: 176,
      columnNumber: 13
    });
  } else if (data === null) {
    body = /* @__PURE__ */ jsxDEV("p", { role: "status", children: strings.loading }, void 0, false, {
      fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
      lineNumber: 182,
      columnNumber: 16
    });
  } else if (data.status === "consent_required") {
    body = /* @__PURE__ */ jsxDEV(ConsentGate, { consent: data.consent, strings, onDecide: (accept) => act(() => setConsent(cmid, accept)) }, void 0, false, {
      fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
      lineNumber: 184,
      columnNumber: 16
    });
  } else {
    const question = data.question?.[0];
    const personas = data.personas ?? [];
    const groupmode = data.sharingmode ?? "individual";
    const namesallowed = data.grouplevel === "named" || data.grouplevel === "named_with_group";
    body = /* @__PURE__ */ jsxDEV(Fragment, { children: [
      /* @__PURE__ */ jsxDEV("div", { "data-region": "commentary", lang: data.locale || void 0, children: data.blocks.map((block) => /* @__PURE__ */ jsxDEV(Block, { block, typing }, block.key, false, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 193,
        columnNumber: 49
      })) }, void 0, false, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 192,
        columnNumber: 17
      }),
      data.source === "translated" ? /* @__PURE__ */ jsxDEV("p", { className: "small text-muted mb-1", "data-region": "translated", children: strings.translatedNote }, void 0, false, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 196,
        columnNumber: 21
      }) : null,
      data.langfallback ? /* @__PURE__ */ jsxDEV("p", { className: "small text-muted mb-1", "data-region": "langfallback", children: strings.languageFallback }, void 0, false, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 199,
        columnNumber: 21
      }) : null,
      question ? /* @__PURE__ */ jsxDEV(
        QuestionForm,
        {
          question,
          strings,
          onSubmit: (value, skip) => act(() => answerQuestion(cmid, question.id, value, skip))
        },
        question.id,
        false,
        {
          fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
          lineNumber: 203,
          columnNumber: 21
        }
      ) : null,
      personas.length > 1 ? /* @__PURE__ */ jsxDEV("div", { className: "mt-3", "data-region": "persona", children: [
        /* @__PURE__ */ jsxDEV("label", { htmlFor: `${id}-persona`, className: "form-label me-2", children: strings.personaLabel }, void 0, false, {
          fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
          lineNumber: 209,
          columnNumber: 25
        }),
        /* @__PURE__ */ jsxDEV(
          "select",
          {
            id: `${id}-persona`,
            className: "form-select form-select-sm d-inline-block w-auto",
            value: data.persona,
            onChange: (e) => {
              const persona = e.target.value;
              setData({ ...data, persona });
              act(() => setPersona(cmid, persona));
            },
            children: personas.map((p) => /* @__PURE__ */ jsxDEV("option", { value: p.key, children: p.name }, p.key, false, {
              fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
              lineNumber: 219,
              columnNumber: 50
            }))
          },
          void 0,
          false,
          {
            fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
            lineNumber: 210,
            columnNumber: 25
          }
        )
      ] }, void 0, true, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 208,
        columnNumber: 21
      }) : null,
      groupmode !== "individual" ? /* @__PURE__ */ jsxDEV("form", { className: "mt-3", "data-region": "sharing", onSubmit: (e) => {
        e.preventDefault();
        act(() => setGroupSharing(cmid, publish, publish && named));
      }, children: [
        /* @__PURE__ */ jsxDEV("fieldset", { children: [
          /* @__PURE__ */ jsxDEV("legend", { className: "h6", children: strings.sharingTitle }, void 0, false, {
            fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
            lineNumber: 230,
            columnNumber: 29
          }),
          /* @__PURE__ */ jsxDEV("p", { className: "small", children: strings.sharingText }, void 0, false, {
            fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
            lineNumber: 231,
            columnNumber: 29
          }),
          data.sharereconsent ? /* @__PURE__ */ jsxDEV("p", { className: "small", role: "status", children: strings.sharingReconsent }, void 0, false, {
            fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
            lineNumber: 232,
            columnNumber: 52
          }) : null,
          /* @__PURE__ */ jsxDEV("div", { className: "form-check", children: [
            /* @__PURE__ */ jsxDEV(
              "input",
              {
                className: "form-check-input",
                type: "checkbox",
                id: `${id}-publish`,
                checked: publish,
                onChange: (e) => setPublish(e.target.checked)
              },
              void 0,
              false,
              {
                fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
                lineNumber: 234,
                columnNumber: 33
              }
            ),
            /* @__PURE__ */ jsxDEV("label", { className: "form-check-label", htmlFor: `${id}-publish`, children: strings.sharingPublish }, void 0, false, {
              fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
              lineNumber: 236,
              columnNumber: 33
            })
          ] }, void 0, true, {
            fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
            lineNumber: 233,
            columnNumber: 29
          }),
          namesallowed ? /* @__PURE__ */ jsxDEV("div", { className: "form-check", children: [
            /* @__PURE__ */ jsxDEV(
              "input",
              {
                className: "form-check-input",
                type: "checkbox",
                id: `${id}-named`,
                checked: named,
                disabled: !publish,
                onChange: (e) => setNamed(e.target.checked)
              },
              void 0,
              false,
              {
                fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
                lineNumber: 240,
                columnNumber: 37
              }
            ),
            /* @__PURE__ */ jsxDEV("label", { className: "form-check-label", htmlFor: `${id}-named`, children: strings.sharingNamed }, void 0, false, {
              fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
              lineNumber: 242,
              columnNumber: 37
            })
          ] }, void 0, true, {
            fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
            lineNumber: 239,
            columnNumber: 33
          }) : null
        ] }, void 0, true, {
          fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
          lineNumber: 229,
          columnNumber: 25
        }),
        /* @__PURE__ */ jsxDEV("button", { type: "submit", className: "btn btn-secondary btn-sm mt-1", children: strings.sharingSave }, void 0, false, {
          fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
          lineNumber: 246,
          columnNumber: 25
        })
      ] }, void 0, true, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 225,
        columnNumber: 21
      }) : null,
      /* @__PURE__ */ jsxDEV("div", { className: "mt-3 d-flex flex-wrap gap-2", children: [
        data.dialogenabled ? /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "btn btn-link btn-sm p-0",
            "aria-expanded": answers !== null,
            "aria-controls": `${id}-answers`,
            onClick: toggleAnswers,
            children: answers !== null ? strings.answersHide : strings.answersShow
          },
          void 0,
          false,
          {
            fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
            lineNumber: 252,
            columnNumber: 25
          }
        ) : null,
        data.consent === "accepted" ? /* @__PURE__ */ jsxDEV(
          "button",
          {
            type: "button",
            className: "btn btn-link btn-sm p-0",
            onClick: () => act(() => setConsent(cmid, false)),
            children: strings.consentWithdraw
          },
          void 0,
          false,
          {
            fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
            lineNumber: 258,
            columnNumber: 25
          }
        ) : null
      ] }, void 0, true, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 250,
        columnNumber: 17
      }),
      answers !== null ? /* @__PURE__ */ jsxDEV("div", { id: `${id}-answers`, "data-region": "answers", className: "mt-2", children: /* @__PURE__ */ jsxDEV(AnswerList, { answers, strings, onDelete: async (questionid) => {
        await act(() => deleteAnswer(cmid, questionid), strings.answerDeleted);
        setAnswers((await getMyAnswers(cmid)).answers);
      } }, void 0, false, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 266,
        columnNumber: 25
      }) }, void 0, false, {
        fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
        lineNumber: 265,
        columnNumber: 21
      }) : null
    ] }, void 0, true, {
      fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
      lineNumber: 191,
      columnNumber: 13
    });
  }
  return /* @__PURE__ */ jsxDEV(
    "section",
    {
      ref: region,
      tabIndex: -1,
      className: "mod_sideline-panel card card-body",
      role: "region",
      "aria-label": strings.region,
      "aria-live": "polite",
      children: [
        body,
        /* @__PURE__ */ jsxDEV("p", { className: "visually-hidden", "data-region": "notice", children: notice }, void 0, false, {
          fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
          lineNumber: 281,
          columnNumber: 13
        })
      ]
    },
    void 0,
    true,
    {
      fileName: "public/mod/sideline/js/esm/src/CommentaryPanel.tsx",
      lineNumber: 277,
      columnNumber: 9
    }
  );
}, "CommentaryPanel");
var CommentaryPanel_default = CommentaryPanel;
export {
  CommentaryPanel_default as default
};
//# sourceMappingURL=CommentaryPanel.dev.js.map
