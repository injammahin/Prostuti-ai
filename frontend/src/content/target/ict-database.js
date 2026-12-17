/** Notes for databases. **bold** marks what to memorise. Section ids match the question groups in the API. */
export default {
  intro: "ছোট টপিক। Primary key, DBMS-এর উদাহরণ আর SQL জানলেই যথেষ্ট।",
  sections: [
    {
      id: "dbms",
      title: "ডেটাবেজ ও DBMS",
      rows: [
        ["ডেটাবেজ", "তথ্যের **সুসংগঠিত রূপ** (৫০তম)"],
        ["DBMS", "**Database Management System** (৪৫তম)"],
        ["Open Source DBMS", "**MySQL** (৪৩তম); আরও PostgreSQL, MongoDB"],
        ["বাণিজ্যিক DBMS", "Oracle, MS SQL Server, IBM DB2, MS Access"],
        ["Oracle-এর প্রতিষ্ঠাতা", "**ল্যারি এলিসন** (৩৫তম), ১৯৭৭"],
        ["ডেটার ক্রম, ছোট থেকে বড়", "বিট → বাইট → **ফিল্ড → রেকর্ড → ফাইল → ডেটাবেজ**"],
      ],
    },
    {
      id: "sql",
      title: "রিলেশন, কী ও SQL",
      rows: [
        ["Relation প্রকাশ পায়", "**Table** দিয়ে (৪০তম)"],
        ["সারি / কলাম", "Record (Tuple) / Field (Attribute)"],
        ["**Primary Key**", "প্রতি রেকর্ড আলাদা করে; **ফাঁকা বা একই** হয় না"],
        ["**Foreign Key**", "অন্য টেবিলের Primary Key; দুই টেবিল জোড়ে"],
        ["Composite Key", "একাধিক ফিল্ড মিলে কী"],
        ["SQL", "**Structured Query Language**"],
      ],
      table: {
        head: ["ভাগ", "কমান্ড"],
        rows: [
          ["DDL (কাঠামো)", "CREATE, ALTER, DROP"],
          ["DML (তথ্য)", "INSERT, UPDATE, DELETE; খোঁজা SELECT"],
          ["DCL (অনুমতি)", "GRANT, REVOKE"],
        ],
      },
      list: [
        "রিলেশন: এক-এক, এক-বহু, বহু-বহু।",
      ],
      warn: "“কোনটি ডেটাবেজ ল্যাংগুয়েজ” প্রশ্নে উত্তর বদলেছে: ৩৫তমে **সবগুলো**, ৩৬ ও ৪৪তমে বিকল্প অনুযায়ী আলাদা। মূল কথা: ডেটাবেজের ভাষা **SQL**; Oracle ও MySQL হলো **DBMS**।",
    },
  ],
}
