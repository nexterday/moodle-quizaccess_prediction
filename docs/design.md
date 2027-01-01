# Design decisions

**The questions are part of the start form of the quiz.** A page of its own would be one more click before every quiz, and the app and other services could walk around it. The price: the form has to stay short, and the Moodle app cannot draw it.

**A guess is kept first and tied to the attempt when the attempt exists.** When the form is checked, Moodle has not created an attempt yet, and it can still refuse to. What was entered waits under the name of the person and the quiz. When the attempt starts, it is tied to it; after 15 minutes without a start it counts as left over. This also works for attempts that Moodle prepares before the quiz opens.

**Results are never stored.** They are read from the quiz each time. It costs a few queries per page. In return a regrade is right at once, and a hidden mark cannot leak from a copy.

**One place decides whether a result may be shown.** It asks the review options of the quiz and the gradebook. While a mark is hidden, no wording, order or colour of the page hints at it. The page does not say why it is hidden either.

**"I would rather not say" always opens the quiz.** Somebody who is afraid of an exam should not have to look at a number first. The price is gaps in the figures.

**The second guess ends when the result has been seen.** In the review, in the gradebook or in the app: from then on it would be no guess. The rule notes when that happened and asks nothing any more.

**Figures grow in steps.** Averages over five people are harmless. Averages over five and then over six are not: the difference is the sixth person. So the page only counts full steps, takes attempts in the order in which they were handed in, and stops at the first one without marks. It rounds to five percent and names shares as "about 4 of 10". Groups are left out if the rest would be a few people. All of this makes the page slower to fill, and it does not stop somebody who keeps changing groups for that purpose.

**What people were told is stored with their answer.** A teacher can open the answers of a class to a file later, but only those given after the change are in it.

**No colours for good and bad, no points for a good guess.** A guess below the result is not a fault. Points would teach people to guess what they can surely reach.

**Presets are copied into the quiz.** A change of a preset does not surprise a quiz that is already running. The price: to change twenty quizzes, somebody has to open twenty quizzes.
