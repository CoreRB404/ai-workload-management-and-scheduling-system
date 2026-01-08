import express from "express";
import cors from "cors";
import dotenv from "dotenv";
import Groq from "groq-sdk";

dotenv.config();

const app = express();
app.use(cors());
app.use(express.json());
app.use(express.static('.'));

const client = new Groq({
  apiKey: process.env.GROQ_API_KEY
});

// Chat endpoint
app.post("/chat", async (req, res) => {
  try {
    const messages = req.body.messages;

    const completion = await client.chat.completions.create({
      model: "llama-3.1-8b-instant",
      messages: messages
    });

    res.json({
      reply: completion.choices[0].message.content
    });

  } catch (error) {
    res.status(500).json({ error: "AI request failed" });
  }
});

app.listen(3000, () => {
  console.log("Server running on http://localhost:3000");
});