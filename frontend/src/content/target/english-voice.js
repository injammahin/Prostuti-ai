/** Notes for Voice change: rules by tense and special structures. **bold** marks what to memorise. Section ids match the question groups in the API. */
export default {
  intro: "Object সামনে, verb \"be + V3\", কর্তা by-এর পরে: বাকিটা ছকে।",
  sections: [
    {
      id: "tense",
      title: "Tense অনুযায়ী passive",
      table: {
        head: ["Tense", "Passive গঠন", "উদাহরণ"],
        rows: [
          ["Present indefinite", "am / is / are + V3", "A letter is written."],
          ["Present continuous", "am / is / are + being + V3", "A letter is being written."],
          ["Present perfect", "has / have + been + V3", "A letter has been written."],
          ["Past indefinite", "was / were + V3", "A letter was written."],
          ["Past continuous", "was / were + being + V3", "A letter **was being written** by Sheila."],
          ["Past perfect", "had + been + V3", "A letter had been written."],
          ["Future", "shall / will + be + V3", "A letter will be written."],
          ["going to", "is going to be + V3", "A shop **is going to be opened** by him."],
          ["Modal", "can / may / must + be + V3", "These doors **must be shut**."],
        ],
      },
    },
    {
      id: "special",
      title: "বিশেষ গঠন",
      table: {
        head: ["Active", "Passive", "নিয়ম"],
        rows: [
          ["Open the window.", "Let the window be opened.", "Imperative: Let + object + be + V3"],
          ["Do not close the door.", "Let not the door be closed.", "না-বোধক"],
          ["Please help me.", "You are requested to help me.", "অনুরোধ"],
          ["Who taught you French?", "By whom were you taught French?", "Who = By whom"],
          ["Do you know them?", "Are they known to you?", "Do / does = Is / are"],
          ["I know him.", "He is known **to** me.", "known to"],
          ["The news surprised me.", "I was surprised **at** the news.", "surprised at"],
          ["The book contains stories.", "Stories are contained **in** the book.", "contained in"],
          ["I heard her sing.", "She was heard **to sing** by me.", "passive-এ to ফেরে"],
          ["People thought that the despot was corrupt.", "The despot was thought to be corrupt.", "say, think, believe"],
          ["People say that he is rich.", "He is said to be rich. / It is said that he is rich.", "দুই রূপ"],
          ["Nobody trusts a traitor.", "A traitor is not trusted by anybody.", "nobody = not…anybody"],
          ["We don't like idle people.", "Idle people are not liked (by us).", "-"],
          ["It is impossible to do this.", "This can't be done.", "impossible = can't"],
          ["One should keep one's promise.", "Promises should be kept.", "one বাদ"],
          ["Honey tastes sweet.", "Honey is sweet when it is tasted.", "quasi-passive"],
        ],
      },
      list: [
        "go, come, sleep, die, belong, resemble, consist, have (থাকা অর্থে) passive হয় না।",
      ],
    },
  ],
}
